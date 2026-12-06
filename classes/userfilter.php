<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 *
 * @package mod_newsletter
 * @copyright 2022 Georg Maißer
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_newsletter;

use context_module;
use stdClass;

/**
 * Holds all the functionality of the user filter.
 */
class userfilter {
    /** @var string[] user table columns that must not be used to filter: secrets, and ids that identify nobody. */
    private const EXCLUDED_USER_FIELDS = ['id', 'password', 'secret', 'lastip', 'phone1', 'phone2', 'address'];

    /** @var string[] the comparison operators a filter may use. */
    private const OPERATORS = ['=', '!=', '<', '>', '~', '!~', '[]', '[!]', '()', '(!)'];

    /**
     * The user table columns a filter may compare.
     *
     * @return string[]
     */
    public static function get_allowed_user_fields(): array {
        global $DB;
        return array_values(array_diff(array_keys($DB->get_columns('user')), self::EXCLUDED_USER_FIELDS));
    }

    /**
     * Decode a stored filter and keep only well-formed conditions on allowed fields.
     *
     * Stored filters can come from a restored backup, so nothing in them is trusted: field names end up
     * in SQL.
     *
     * @param string|null $userfilter the json stored with the issue
     * @return stdClass[] the valid conditions, each with pf or cpf, operator, value and addcondition
     */
    public static function get_valid_filters(?string $userfilter): array {
        global $DB;

        if (empty($userfilter)) {
            return [];
        }
        $decoded = json_decode($userfilter);
        if (!is_array($decoded)) {
            return [];
        }

        $userfields = self::get_allowed_user_fields();
        $filters = [];
        foreach ($decoded as $condition) {
            if (!is_object($condition)) {
                continue;
            }
            $operator = $condition->operator ?? null;
            if (!is_string($operator) || !in_array($operator, self::OPERATORS, true)) {
                continue;
            }
            $filter = new stdClass();
            if (isset($condition->pf) && is_string($condition->pf) && in_array($condition->pf, $userfields, true)) {
                $filter->pf = $condition->pf;
            } else if (
                isset($condition->cpf) && is_string($condition->cpf)
                && $DB->record_exists('user_info_field', ['shortname' => $condition->cpf])
            ) {
                $filter->cpf = $condition->cpf;
            } else {
                continue;
            }
            $filter->operator = $operator;
            $filter->value = isset($condition->value) && is_scalar($condition->value) ? (string) $condition->value : '';
            $addcondition = $condition->addcondition ?? null;
            $filter->addcondition = in_array($addcondition, ['AND', 'OR'], true) ? $addcondition : null;
            $filters[] = $filter;
        }
        return $filters;
    }

    /**
     * The users a filter matches, out of the given ones.
     *
     * @param string|null $userfilter the json stored with an issue or section
     * @param int[] $userids the users to check
     * @return int[] the matching user ids; all of them when the filter has no valid condition
     */
    public static function filter_userids(?string $userfilter, array $userids): array {
        global $DB;

        $userids = array_values(array_unique(array_map('intval', $userids)));
        if (empty($userids) || empty(self::get_valid_filters($userfilter))) {
            return $userids;
        }
        $matching = [];
        foreach (array_chunk($userids, 1000) as $chunk) {
            [$insql, $params] = $DB->get_in_or_equal($chunk, SQL_PARAMS_NAMED, 'filteruid');
            $select = 'SELECT u.id';
            $from = ' FROM {user} u ';
            $where = "WHERE u.id $insql";
            self::add_sql($select, $from, $where, $params, $userfilter);
            foreach ($DB->get_records_sql($select . $from . $where, $params) as $record) {
                $matching[] = (int) $record->id;
            }
        }
        return $matching;
    }

    /**
     * Re-encode a stored filter with only its valid conditions.
     *
     * @param string|null $userfilter the json stored with the issue
     * @return string json, or '' when no condition is left
     */
    public static function clean_json(?string $userfilter): string {
        $filters = self::get_valid_filters($userfilter);
        return empty($filters) ? '' : json_encode($filters);
    }
    /**
     * Add alls the form elements needed.
     *
     * @param \MoodleQuickForm $mform
     * @param int $newsletterid
     * @param mixed $userfilter the saved filter, if any
     * @return void
     */
    public static function insert_form_elements(&$mform, $newsletterid, $userfilter) {

        global $DB;

        $profilefields = [];

        // Choose the user profile field which is used to store each user's price category.
        $customfields = $DB->get_records('user_info_field', null, '', 'id, name, shortname');

        if (!empty($customfields)) {
            // Create an array of key => value pairs for the dropdown.
            foreach ($customfields as $cpf) {
                $profilefields['cpf_' . $cpf->shortname] = $cpf->name;
            }
        }

        $stringmanager = get_string_manager();

        // Standard user fields, without the excluded ones.
        foreach (self::get_allowed_user_fields() as $key) {
            if ($stringmanager->string_exists($key, 'core')) {
                $profilefields[$key] = get_string($key);
            } else {
                $profilefields[$key] = $key;
            }
        }
        asort($profilefields);
        $nofilter = get_string('nofilter', 'mod_newsletter');
        array_unshift($profilefields, $nofilter);

        $operators = [
            '=' => get_string('equals', 'mod_newsletter'),
            '!=' => get_string('equalsnot', 'mod_newsletter'),
            '<' => get_string('lowerthan', 'mod_newsletter'),
            '>' => get_string('biggerthan', 'mod_newsletter'),
            '~' => get_string('contains', 'mod_newsletter'),
            '!~' => get_string('containsnot', 'mod_newsletter'),
            '[]' => get_string('inarray', 'mod_newsletter'),
            '[!]' => get_string('notinarray', 'mod_newsletter'),
            '()' => get_string('isempty', 'mod_newsletter'),
            '(!)' => get_string('isnotempty', 'mod_newsletter'),
        ];

        $addcondition = [
            0 => '',
            'AND' => get_string('AND', 'mod_newsletter'),
            'OR' => get_string('OR', 'mod_newsletter'),
        ];

        $mform->addElement(
            'select',
            'userprofilefield1_field',
            get_string('userprofilefield_field', 'mod_newsletter'),
            $profilefields
        );
        $mform->setDefault('userprofilefield1_field', "0");

        $mform->addElement(
            'select',
            'userprofilefield1_operator',
            get_string('userprofilefield_operator', 'mod_newsletter'),
            $operators
        );
        $mform->hideIf('userprofilefield1_operator', 'userprofilefield1_field', 'eq', 0);

        $mform->addElement(
            'text',
            'userprofilefield1_value',
            get_string('userprofilefield_value', 'mod_newsletter')
        );
        $mform->setType('userprofilefield1_value', PARAM_RAW);
        $mform->hideIf('userprofilefield1_value', 'userprofilefield1_field', 'eq', 0);

        $mform->addElement(
            'select',
            'userprofilefield2_addcondition',
            get_string('userprofilefield_addcondition', 'mod_newsletter'),
            $addcondition
        );
        $mform->hideIf('userprofilefield2_addcondition', 'userprofilefield1_field', 'eq', 0);

        $mform->addElement(
            'select',
            'userprofilefield2_field',
            get_string('userprofilefield_field', 'mod_newsletter'),
            $profilefields
        );
        $mform->hideIf('userprofilefield2_field', 'userprofilefield2_addcondition', 'eq', 0);
        $mform->hideIf('userprofilefield2_field', 'userprofilefield1_field', 'eq', 0);

        $mform->addElement(
            'select',
            'userprofilefield2_operator',
            get_string('userprofilefield_operator', 'mod_newsletter'),
            $operators
        );
        $mform->hideIf('userprofilefield2_operator', 'userprofilefield2_addcondition', 'eq', 0);
        $mform->hideIf('userprofilefield2_operator', 'userprofilefield1_field', 'eq', 0);

        $mform->addElement(
            'text',
            'userprofilefield2_value',
            get_string('userprofilefield_value', 'mod_newsletter')
        );
        $mform->setType('userprofilefield2_value', PARAM_RAW);
        $mform->hideIf('userprofilefield2_value', 'userprofilefield2_addcondition', 'eq', 0);
        $mform->hideIf('userprofilefield2_value', 'userprofilefield1_field', 'eq', 0);

        $count = self::return_number_of_filtered_recipients($newsletterid, $userfilter);

        $mform->registerNoSubmitButton('calculatefilteredusers');
        $elements = [
            $mform->createElement(
                'static',
                'filtereduserscount',
                "filtereduserscount",
                get_string('filteredusercount', 'mod_newsletter', $count)
            ),
            $mform->createElement('submit', 'calculatefilteredusers', get_string('calculateusers', 'mod_newsletter')),
        ];
        $mform->addGroup($elements, 'calculateusersgroup', 'calculateusersgroup', [' '], false);
    }

    /**
     * Interprets the form data and returns the right json generated from it.
     *
     * @param [type] $data
     * @return string
     */
    public static function return_json_from_form($data) {

        $counter = 1;
        $returnarray = [];

        // Right now, we only have two possible conditions.
        while ($counter < 3) {
            $fieldprefix = 'userprofilefield' . $counter . '_';

            // If there is no field set, we don't save.
            if (empty($data->{$fieldprefix . 'field'}) && $counter === 1) {
                return '';
            } else if (empty($data->{$fieldprefix . 'field'})) {
                $counter++;
                continue;
            }

            if (($counter > 1) && empty($data->{$fieldprefix . 'addcondition'})) {
                $counter++;
                continue;
            }

            $filter = new stdClass();

            // We need to know if this is custom profile or normal profile.
            if (substr($data->{$fieldprefix . 'field'}, 0, 4) === 'cpf_') {
                $filter->cpf = substr($data->{$fieldprefix . 'field'}, 4);
            } else {
                $filter->pf = $data->{$fieldprefix . 'field'};
            }

            $filter->operator = $data->{$fieldprefix . 'operator'};
            $filter->value = $data->{$fieldprefix . 'value'};
            $filter->addcondition = $data->{$fieldprefix . 'addcondition'} ?? null;

            $returnarray[] = $filter;
            $counter++;
        }

        return json_encode($returnarray);
    }

    /**
     * Adds the sql code to the existing sql to apply the filter.
     *
     * @param string $select
     * @param string $from
     * @param string $where
     * @param array $params
     * @param string $userfilter
     * @return void
     */
    public static function add_sql(
        string &$select,
        string &$from,
        string &$where,
        array &$params,
        string $userfilter
    ) {

        $filterobjects = self::get_valid_filters($userfilter);
        if (empty($filterobjects)) {
            return;
        }

        // We can have two objects.
        $counter = 1;
        $addwhere = '';
        $addselect = '';
        $addfrom = '';
        foreach ($filterobjects as $filterobject) {
            // We don't have an addcondition for the first filter.
            if ($counter > 1) {
                if (!empty($filterobject->addcondition)) {
                    // Make sure we add the right markers, because we have a second condition here.
                    switch ($filterobject->addcondition) {
                        case 'AND':
                            // Add right sql.

                            $addwhere .= ' AND ';
                            break;
                        case 'OR':
                            // Add right sql.
                            $addwhere .= ' OR ';
                            break;
                    }
                } else {
                    continue;
                }
            }

            $operator = $filterobject->operator;

            // Decide whether it is a user field or a custom user field.

            if (isset($filterobject->pf)) {
                $fieldname = $filterobject->pf;
                $value = $filterobject->value;

                // Add the sql for comparioson.
                $addwhere .= self::return_where(
                    "u.$fieldname",
                    $value,
                    $operator,
                    $counter,
                    $params
                );
            } else if (isset($filterobject->cpf)) {
                // Add this sql for comparison.

                $shortname = $filterobject->cpf;
                $value = $filterobject->value;

                $params['paramcpfb' . $counter] = $shortname;

                $addselect .= " , s$counter.data AS cpfdata$counter ";
                $addfrom .= " LEFT JOIN (
                    SELECT ud.*, uif.shortname
                    FROM {user_info_data} ud
                    JOIN {user_info_field} uif ON ud.fieldid=uif.id
                    WHERE uif.shortname=:paramcpfb$counter
                ) as s$counter
                ON u.id = s$counter.userid ";
                $addwhere .= self::return_where(
                    "s$counter.data",
                    $value,
                    $operator,
                    $counter,
                    $params
                );
            }
            $counter++;
        }

        $select .= $addselect;
        $from .= $addfrom;

        $where .= " AND ( $addwhere ) ";
    }

    /**
     * Returns where sql string and adds params, based on input & Operator.
     * @param string $dbvalue
     * @param string $formvalue
     * @param string $operator
     * @param int $counter
     * @param array $params
     * @return string
     */
    private static function return_where(
        string $dbvalue,
        string $formvalue,
        string $operator,
        int $counter,
        array &$params
    ) {
        global $DB;

        $inparams = [];

        switch ($operator) {
            case '=':
                $dbvalue = $DB->sql_compare_text($dbvalue);
                $formvalue = $DB->sql_compare_text($formvalue);
                $inparams["paramop$counter"] = $formvalue;
                $fragment = "$dbvalue = :paramop$counter";

                break;
            case '!=':
                $dbvalue = $DB->sql_compare_text($dbvalue);
                $formvalue = $DB->sql_compare_text($formvalue);
                $inparams["paramop$counter"] = $formvalue;
                $fragment = $DB->sql_equal($dbvalue, ":paramop$counter", false, false, true);

                // With <> we need to add "OR IS NULL".
                $fragment .= " OR $dbvalue IS NULL ";

                break;
            case '~':
                $dbvalue = $DB->sql_compare_text($dbvalue);
                $formvalue = $DB->sql_compare_text($formvalue);
                $inparams["paramop$counter"] = "%$formvalue%";
                $fragment = $DB->sql_like($dbvalue, ":paramop$counter", false, false);
                break;
            case '!~':
                $dbvalue = $DB->sql_compare_text($dbvalue);
                $formvalue = $DB->sql_compare_text($formvalue);
                $inparams["paramop$counter"] = "%$formvalue%";
                $fragment = $DB->sql_like($dbvalue, ":paramop$counter", false, false, true);

                // With <> we need to add "OR IS NULL".
                $fragment .= " OR $dbvalue IS NULL ";
                break;
            case '[]':
                $array = explode(',', $formvalue);
                [$fragment, $inparams] = $DB->get_in_or_equal($array, SQL_PARAMS_NAMED, "paramop$counter");
                $fragment = $dbvalue . " $fragment";
                break;
            case '[!]':
                $array = explode(',', $formvalue);
                [$fragment, $inparams] = $DB->get_in_or_equal($array, SQL_PARAMS_NAMED, "paramop$counter", false);
                $fragment = $dbvalue . " $fragment";

                // With <> we need to add "OR IS NULL".
                $fragment .= " OR $dbvalue IS NULL ";
                break;
            case '()':
                $fragment = $dbvalue . " IS NULL";
                $fragment .= " OR $dbvalue = ''"; // To also cover empty strings.
                break;
            case '(!)':
                $fragment = $dbvalue . " IS NOT NULL";
                $fragment .= " AND $dbvalue <> ''"; // To also cover empty strings.
                break;
            case '>':
                $inparams["paramop$counter"] = $formvalue;
                $fragment = $dbvalue . " > :paramop$counter";
                break;
            case '<':
                $inparams["paramop$counter"] = $formvalue;
                $fragment = $dbvalue . " < :paramop$counter";
                break;
        }

        $sql = " $fragment ";

        $params = array_merge($params, $inparams);

        return $sql;
    }

    /**
     * Put the saved user filter of an issue into the form values.
     *
     * @param stdClass $issue
     * @param array $setarry the form values
     * @return void
     */
    public static function set_form_values($issue, &$setarry) {

        // Only if it's a loaded isse from DB, we need to set form values, else we can abort.
        if (empty($issue->id) || empty($issue->userfilter)) {
            return;
        }
        $filterobjects = self::get_valid_filters($issue->userfilter);

        $counter = 1;
        foreach ($filterobjects as $filterobject) {
            $prefix = "userprofilefield$counter" . "_";

            if (isset($filterobject->cpf)) {
                $setarry[$prefix . "field"] = "cpf_" . $filterobject->cpf;
            } else if (isset($filterobject->pf)) {
                $setarry[$prefix . "field"] = $filterobject->pf;
            }

            $setarry[$prefix . "value"] = $filterobject->value ?? null;
            $setarry[$prefix . "addcondition"] = $filterobject->addcondition ?? null;
            $setarry[$prefix . "operator"] = $filterobject->operator ?? null;

            $counter++;
        }
    }

    /**
     * Undocumented function
     *
     * @param stdClass $issue
     * @return void
     */
    public static function user_can_see_this_issue(stdClass $issue) {

        global $USER;

        [, $cm] = get_course_and_cm_from_instance($issue->newsletterid, 'newsletter');
        $context = context_module::instance($cm->id);
        // A user having these rights, can always see the issue.
        if (has_capability('mod/newsletter:editissue', $context)) {
            return true;
        }

        $user = $USER;

        $pereviousresult = true;
        $result = null;

        $userfilters = self::get_valid_filters($issue->userfilter ?? '');
        if (!empty($userfilters)) {
            profile_load_custom_fields($user);

            foreach ($userfilters as $userfilter) {
                if (!empty($userfilter->pf)) {
                    $uservalue = $user->{$userfilter->pf} ?? null;

                    $prelimanaryresult = self::check_user_values(
                        $userfilter->value,
                        $uservalue,
                        $userfilter->operator
                    );
                } else if (!empty($userfilter->cpf)) {
                    $uservalue = $user->profile[$userfilter->cpf] ?? null;

                    $prelimanaryresult = self::check_user_values(
                        $userfilter->value,
                        $uservalue,
                        $userfilter->operator
                    );
                } else {
                    // If there is no valid field, we can skip the rest right away.
                    $prelimanaryresult = true;
                }

                if (isset($userfilter->addcondition)) {
                    switch ($userfilter->addcondition) {
                        case 'AND':
                            $result = $pereviousresult && $prelimanaryresult;
                            break;
                        case 'OR':
                            $result = $pereviousresult || $prelimanaryresult;
                            break;
                        default:
                            $result = $pereviousresult;
                    }
                }
                $pereviousresult = $prelimanaryresult;
            }
        }

        $result = $result ?? $pereviousresult;

        return $result;
    }

    /**
     * Whether a user's field value meets a filter condition.
     *
     * @param string $fieldvalue value of the condition
     * @param mixed $uservalue the user's value, null if the user has none
     * @param string $operator operator of the condition
     * @return bool
     */
    private static function check_user_values(string $fieldvalue, $uservalue, string $operator) {

        $result = false;

        // We accept null as uservalue only in case of one operator.
        if ($uservalue === null && $operator != '()') {
            return false;
        }

        switch ($operator) {
            case '=':
                return $uservalue == $fieldvalue;
            case '!=':
                return $uservalue != $fieldvalue;
            case '~':
                $pos = strpos($uservalue, $fieldvalue);

                if ($pos == false) {
                    return false;
                } else {
                    return true;
                }
            case '!~':
                $pos = strpos($uservalue, $fieldvalue);

                if ($pos != false) {
                    return false;
                } else {
                    return true;
                }
            case '[]':
                $array = explode(',', $fieldvalue);
                return in_array($uservalue, $array);
            case '[!]':
                $array = explode(',', $fieldvalue);
                return !in_array($uservalue, $array);
            case '()':
                return empty($uservalue);
            case '(!)':
                return !empty($uservalue);
            case '>':
                return $uservalue > $fieldvalue;
            case '<':
                return $uservalue < $fieldvalue;
        }
        return $result;
    }


    /**
     * Count the recipients a given filter leaves.
     *
     * @param int $newsletterid the newsletter instance id
     * @param string $userfilter the encoded filter
     * @return int the number of matching recipients
     */
    private static function return_number_of_filtered_recipients($newsletterid, $userfilter) {

        return count(newsletter_get_all_valid_recipients($newsletterid, $userfilter));
    }
}
