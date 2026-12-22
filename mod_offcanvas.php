<?php
/**
 * @package     Joomla.Site
 * @subpackage  mod_offcanvas
 * @author      joomla.center <info@joomla.center>
 * @copyright   (C) 2026 joomla.center
 * @license     GNU General Public License version 2 or later
 * @version     1.1.7
 * @since       2026-08
 * @link        https://joomcenter.net
 */

defined('_JEXEC') or die();

use Joomla\CMS\Factory;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Helper\ModuleHelper;

$app = Factory::getApplication();
$document = $app->getDocument();
$wa = $document->getWebAssetManager();

// Load only the Bootstrap Offcanvas asset. HTMLHelper::_('bootstrap.offcanvas')
// must not be used here because it creates an instance before the panel is
// moved to document.body and Bootstrap then keeps the old backdrop container.
$wa->useScript('bootstrap.offcanvas');

$wa->registerAndUseStyle(
    'mod_offcanvas.styles',
    'modules/mod_offcanvas/css/mod-offcanvas.css',
    ['version' => 'auto']
);

$wa->registerAndUseScript(
    'mod_offcanvas.script',
    'modules/mod_offcanvas/js/mod-offcanvas.js',
    ['version' => 'auto'],
    ['defer' => true],
    ['bootstrap.offcanvas']
);

if ((int) $params->get('offcanvas-bootstraponcss', 0) === 1) {
    HTMLHelper::_('bootstrap.loadCss');
}

// When the button must be displayed in another module position, add a hidden
// anchor to that position. If the position was rendered earlier in the template,
// update its existing document buffer. If it is rendered later, append the anchor
// through Joomla's onAfterRenderModules event.
$buttonPosition = (string) $params->get('offcanvas-buttonposition', 'button-style-module');
$buttonModulePosition = trim((string) $params->get('offcanvas-buttonmoduleposition', ''));
$buttonPositionAnchor = (string) (int) $module->id;

if ($buttonPosition === 'button-style-position' && $buttonModulePosition !== '' && method_exists($document, 'getBuffer')) {
    $anchorHtml = '<span class="mod-offcanvas-position-anchor" data-offcanvas-position-anchor="'
        . htmlspecialchars($buttonPositionAnchor, ENT_QUOTES, 'UTF-8')
        . '" hidden aria-hidden="true"></span>';

    $buffers = $document->getBuffer();
    $positionBuffers = is_array($buffers)
        ? ($buffers['modules'][$buttonModulePosition] ?? null)
        : null;

    if (is_array($positionBuffers)) {
        foreach ($positionBuffers as $title => $content) {
            if (!is_string($content) || strpos($content, 'data-offcanvas-position-anchor="' . $buttonPositionAnchor . '"') !== false) {
                continue;
            }

            $document->setBuffer(
                $content . $anchorHtml,
                [
                    'type' => 'modules',
                    'name' => $buttonModulePosition,
                    'title' => $title === '' ? null : $title,
                ]
            );
        }
    }

    try {
        $app->getDispatcher()->addListener(
            'onAfterRenderModules',
            static function ($event) use ($buttonModulePosition, $buttonPositionAnchor, $anchorHtml): void {
                if (!method_exists($event, 'getAttributes')
                    || !method_exists($event, 'getContent')
                    || !method_exists($event, 'updateContent')) {
                    return;
                }

                $attributes = $event->getAttributes();

                if (($attributes['name'] ?? '') !== $buttonModulePosition) {
                    return;
                }

                $content = (string) $event->getContent();

                if (strpos($content, 'data-offcanvas-position-anchor="' . $buttonPositionAnchor . '"') !== false) {
                    return;
                }

                $event->updateContent($content . $anchorHtml);
            }
        );
    } catch (\Throwable $e) {
        // The JavaScript fallback will try to locate the position container.
    }
}

require ModuleHelper::getLayoutPath('mod_offcanvas', $params->get('layout', 'default'));

$customCss = trim((string) $params->get('css', ''));

if ($customCss !== '') {
    $document->addStyleDeclaration($customCss);
}
