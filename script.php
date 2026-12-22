<?php
/**
 * @license     GNU General Public License version 2 or later
 */

defined('_JEXEC') or die();

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;

final class Mod_OffcanvasInstallerScript
{
    public function postflight($type, $parent): void
    {
        $app = Factory::getApplication();

        if ($type === 'update' && $app->isClient('administrator')) {
            $app->getLanguage()->load('mod_offcanvas.sys', JPATH_SITE . '/modules/mod_offcanvas');
            $app->enqueueMessage(Text::_('MOD_OFFCANVAS_UPDATE_NOTICE'), 'info');
        }
    }
}
