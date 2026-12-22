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

use Joomla\CMS\Helper\ModuleHelper;
use Joomla\CMS\Language\Text;
use Joomla\Registry\Registry;

$contentType = (int) $params->get('offcanvas-contenttype', 0);
$moduleId = (int) $params->get('offcanvas-moduleid', 0);
$moduleMode = (string) $params->get('offcanvas-modulemode', 'render');

if (!in_array($moduleMode, ['render', 'move'], true)) {
    $moduleMode = 'render';
}
$selector = trim((string) $params->get('class', '.copied-content'));
$copyAll = (int) $params->get('koll', 0) === 1;
$copyParent = (int) $params->get('what', 1) === 0;
$customContent = (string) $params->get('polz-content', '');
$prepareContent = (int) $params->get('prepare_content', 0) === 1;
$wrapperClasses = preg_split('/\s+/', trim((string) $params->get('moduleclass_sfx', 'offcanvas-wrapper')), -1, PREG_SPLIT_NO_EMPTY);
$wrapperClasses = array_values(array_filter($wrapperClasses ?: ['offcanvas-wrapper'], static fn ($className) => preg_match('/^-?[_a-zA-Z]+[_a-zA-Z0-9-]*$/', $className) === 1));
$sourceModuleClasses = [];

if ($contentType === 0 && $moduleId > 0) {
    $selectedModule = ModuleHelper::getModuleById((string) $moduleId);

    if (!empty($selectedModule->id)) {
        $selectedParams = new Registry((string) ($selectedModule->params ?? ''));
        $sourceModuleClasses = preg_split(
            '/\s+/',
            trim((string) $selectedParams->get('moduleclass_sfx', '')),
            -1,
            PREG_SPLIT_NO_EMPTY
        ) ?: [];
        $sourceModuleClasses = array_values(array_filter(
            $sourceModuleClasses,
            static fn ($className) => preg_match('/^-?[_a-zA-Z]+[_a-zA-Z0-9-]*$/', $className) === 1
        ));
    }
}

$breakpoint = max(0, (int) $params->get('offcanvas-where', 991));
$buttonPosition = (string) $params->get('offcanvas-buttonposition', 'button-style-module');
$buttonModulePosition = trim((string) $params->get('offcanvas-buttonmoduleposition', ''));
$buttonPositionAnchor = isset($buttonPositionAnchor) ? (string) $buttonPositionAnchor : (string) (int) $module->id;
$buttonTextDirection = (string) $params->get('offcanvas-buttonpositiontext', 'ltr');
$buttonText = (string) $params->get('offcanvas-buttontext', Text::_('MOD_OFFCANVAS_BUTTONTEXT-DEFAULT'));
$buttonIcon = trim((string) $params->get('offcanvas-buttonicon', ''));
$buttonStyle = (string) $params->get('offcanvas-buttonstyle', 'btn-primary');
$buttonSize = (string) $params->get('offcanvas-buttonsize', '');
$panelPosition = (string) $params->get('offcanvas-posstyle', 'offcanvas-start');
$backdrop = (string) $params->get('offcanvas-background', 'true');
$allowScroll = (string) $params->get('offcanvas-backgroundscroll', 'true');

$textDirectionClass = 'ltr';
if (in_array($buttonPosition, ['button-style-left', 'button-style-right'], true) && $buttonTextDirection === 'rtl') {
    $textDirectionClass = 'rtl';
}

$containerId = 'offcanvas-module-container-' . (int) $module->id;
$buttonId = 'offcanvas-button-' . (int) $module->id;
$panelId = 'offcanvas-module-' . (int) $module->id;
$panelLabelId = $panelId . '-label';

$options = [
    'id' => (int) $module->id,
    'containerId' => $containerId,
    'buttonId' => $buttonId,
    'panelId' => $panelId,
    'breakpoint' => $breakpoint,
    'buttonPosition' => $buttonPosition,
    'buttonModulePosition' => $buttonModulePosition,
    'buttonPositionAnchor' => $buttonPositionAnchor,
    'contentType' => $contentType,
    'moduleMode' => $moduleMode,
    'moduleId' => $moduleId,
    'sourceModuleClasses' => $sourceModuleClasses,
    'selector' => $selector,
    'copyAll' => $copyAll,
    'copyParent' => $copyParent,
    'wrapperClasses' => $wrapperClasses,
];
?>
<div class="offcanvas-module-container" id="<?php echo htmlspecialchars($containerId, ENT_QUOTES, 'UTF-8'); ?>">
    <?php if ($contentType === 0 && $moduleMode === 'render' && $moduleId > 0) : ?>
        <?php
        $selectedModule = ModuleHelper::getModuleById((string) $moduleId);

        if (!empty($selectedModule->id) && (int) $selectedModule->id !== (int) $module->id) {
            echo ModuleHelper::renderModule($selectedModule, ['style' => 'none']);
        }
        ?>
    <?php elseif ($contentType === 1) : ?>
        <div class="copiedcontent-container" data-offcanvas-copy-target></div>
    <?php elseif ($contentType === 2) : ?>
        <?php
        if ($prepareContent) {
            echo Joomla\CMS\HTML\HTMLHelper::_('content.prepare', $customContent, '', 'mod_offcanvas.content');
        } else {
            echo $customContent;
        }
        ?>
    <?php endif; ?>
</div>

<div class="offcanvas-button-container d-none" id="<?php echo htmlspecialchars($buttonId, ENT_QUOTES, 'UTF-8'); ?>">
    <button
        class="btn <?php echo htmlspecialchars($buttonStyle . ' ' . $buttonSize . ' ' . $textDirectionClass, ENT_QUOTES, 'UTF-8'); ?>"
        type="button"
        data-bs-toggle="offcanvas"
        data-bs-target="#<?php echo htmlspecialchars($panelId, ENT_QUOTES, 'UTF-8'); ?>"
        aria-controls="<?php echo htmlspecialchars($panelId, ENT_QUOTES, 'UTF-8'); ?>"
    >
        <?php if ($buttonIcon !== '') : ?>
            <span class="<?php echo htmlspecialchars($buttonIcon, ENT_QUOTES, 'UTF-8'); ?>" aria-hidden="true"></span>
        <?php endif; ?>
        <span class="offcanvas-button-text"><?php echo htmlspecialchars($buttonText, ENT_QUOTES, 'UTF-8'); ?></span>
    </button>
</div>

<div
    class="offcanvas-container offcanvas <?php echo htmlspecialchars($panelPosition, ENT_QUOTES, 'UTF-8'); ?>"
    tabindex="-1"
    data-bs-backdrop="<?php echo $backdrop === 'false' ? 'false' : 'true'; ?>"
    data-bs-scroll="<?php echo $allowScroll === 'false' ? 'false' : 'true'; ?>"
    id="<?php echo htmlspecialchars($panelId, ENT_QUOTES, 'UTF-8'); ?>"
    aria-labelledby="<?php echo htmlspecialchars($panelLabelId, ENT_QUOTES, 'UTF-8'); ?>"
>
    <div class="offcanvas-header">
        <span class="visually-hidden" id="<?php echo htmlspecialchars($panelLabelId, ENT_QUOTES, 'UTF-8'); ?>">
            <?php echo htmlspecialchars($module->title, ENT_QUOTES, 'UTF-8'); ?>
        </span>
        <button type="button" class="btn-close text-reset" data-bs-dismiss="offcanvas" aria-label="<?php echo Text::_('JCLOSE'); ?>"></button>
    </div>
    <div class="offcanvas-body"></div>
</div>

<script type="application/json" class="mod-offcanvas-options"><?php echo json_encode($options, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES); ?></script>
