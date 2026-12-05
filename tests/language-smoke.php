<?php
// Reproduce the installer's function-scope include without a database.
error_reporting(E_ALL);
set_error_handler(function ($severity, $message, $file, $line) {
    throw new ErrorException($message, 0, $severity, $file, $line);
});

function loadLocale($path)
{
    require $path;
}

function checkLocale($condition, $message)
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

$files = glob(__DIR__ . '/../language/*.php');
checkLocale(count($files) >= 12, 'Expected all bundled locales');
foreach ($files as $path) {
    // Locale resources must not reference numbered core language arrays.
    checkLocale(!preg_match('/\$LANG[0-9]+\b/', file_get_contents($path)), $path . ': core language dependency');
    $expected = null;
    foreach (array(false, true) as $coreLoaded) {
        foreach (array('LANG09', 'LANG32', 'LANG_SEARCHRANK_1',
            'PLG_searchrank_MESSAGE3002', 'LANG_configsections',
            'LANG_confignames', 'LANG_configsubgroups', 'LANG_tab',
            'LANG_fs', 'LANG_configselects') as $name) {
            unset($GLOBALS[$name]);
        }
        if ($coreLoaded) {
            $GLOBALS['LANG09'] = array(70 => 'Core no results');
            $GLOBALS['LANG32'] = array(9 => 'Core upgrade message');
        }
        // A scoped require must populate the global plugin and config arrays.
        loadLocale($path);
        checkLocale(!empty($GLOBALS['LANG_SEARCHRANK_1']['noresults']), $path . ': missing no-results message');
        checkLocale(!empty($GLOBALS['PLG_searchrank_MESSAGE3002']), $path . ': missing upgrade message');
        foreach (array('LANG_configsections', 'LANG_confignames',
            'LANG_configsubgroups', 'LANG_tab', 'LANG_fs', 'LANG_configselects') as $name) {
            checkLocale(isset($GLOBALS[$name]['searchrank']), $path . ': missing ' . $name);
        }
        $actual = array($GLOBALS['LANG_SEARCHRANK_1'], $GLOBALS['PLG_searchrank_MESSAGE3002']);
        if (!$coreLoaded) {
            $expected = $actual;
        } else {
            checkLocale($actual === $expected, $path . ': core translations changed plugin messages');
            checkLocale($GLOBALS['LANG09'] === array(70 => 'Core no results'), $path . ': core LANG09 modified');
            checkLocale($GLOBALS['LANG32'] === array(9 => 'Core upgrade message'), $path . ': core LANG32 modified');
        }
    }
}
echo "Installer language scope checks passed (" . count($files) . " locales)." . PHP_EOL;
