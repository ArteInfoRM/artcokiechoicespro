<?php
/**
 *  2009-2027 Tecnoacquisti.com
 *
 *  For support feel free to contact us on our website at http://www.tecnoacquisti.com
 *
 *  @author    Arte e Informatica <shop@tecnoacquisti.com>
 *  @copyright 2009-2027 Arte e Informatica
 *  @license   One Paid Licence By WebSite Using This Module. No Rent. No Sell. No Share.
 *  @version   1.8.2
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

/**
 * Register the optional banner hook without changing existing shop preferences.
 *
 * @param Module $object
 *
 * @return bool
 */
function upgrade_module_1_8_2($object)
{
    return $object->registerHook('displayBeforeBodyClosingTag');
}
