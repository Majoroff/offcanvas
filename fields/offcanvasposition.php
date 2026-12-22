<?php
/**
 * @license     GNU General Public License version 2 or later
 */

defined('_JEXEC') or die();

use Joomla\CMS\Factory;
use Joomla\Component\Modules\Administrator\Field\ModulesPositionField;

class JFormFieldOffcanvasPosition extends ModulesPositionField
{
    protected $type = 'OffcanvasPosition';

    public function getOptions()
    {
        Factory::getApplication()->bootComponent('com_modules');

        return parent::getOptions();
    }
}
