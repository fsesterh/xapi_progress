<?php

/**
 * ilXapiProgressConfig
 */
class ilXapiProgressConfig
{
    const RESTRICTED_NONE = 0;
    const RESTRICTED_BY_LOCAL_READABILITY = 1;
    const RESTRICTED_BY_ORG_UNITS = 2;
    const LRS_STATEMENT_LIMIT = 100;
    const PREFIX = "uihk_xapip";

    public static function getValue(string $key) :?string {
        global $DIC;
        return $DIC->settings()->get(self::PREFIX. "_" . $key);
    }

    public static function setValue(string $key, string $value) : void
    {
        global $DIC;
        $DIC->settings()->set(self::PREFIX. "_" . $key, $value);
    }

    public static function getExtendedNames() : bool
    {
        return false;
    }

}