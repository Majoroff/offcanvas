/**
 * Name:         mod_offcanvas
 * Author:       joomla.center
 * Created:      2026-08
 * Author Email: info@joomla.center
 * Author URL:   https://joomcenter.net
 * Copyright:    (C) 2026 joomla.center
 * License:      GNU General Public License version 2 or later
 * Version:      1.1.7
 */

(() => {
    'use strict';

    const instances = new Map();
    const backdropBodyClass = 'mod-offcanvas-backdrop-visible';
    const positionClasses = [
        'button-style-left',
        'button-style-right',
        'button-style-top',
        'button-style-bottom'
    ];

    const getPositionContainer = (position) => {
        if (!positionClasses.includes(position)) {
            return null;
        }

        let container = document.querySelector(`body > .${position}.mod-offcanvas-buttons`);

        if (!container) {
            container = document.createElement('div');
            container.className = `${position} mod-offcanvas-buttons`;
            document.body.appendChild(container);
        }

        return container;
    };

    const escapeSelector = (value) => {
        if (window.CSS?.escape) {
            return window.CSS.escape(String(value));
        }

        return String(value).replace(/[^a-zA-Z0-9_-]/g, (character) => `\\${character}`);
    };

    const findModulePositionTarget = (position, anchor) => {
        if (anchor) {
            const marker = Array.from(
                document.querySelectorAll('[data-offcanvas-position-anchor]')
            ).find((element) => element.dataset.offcanvasPositionAnchor === String(anchor));

            if (marker?.parentNode) {
                return { container: marker.parentNode, marker };
            }
        }

        if (!position) {
            return null;
        }

        const dataContainer = Array.from(
            document.querySelectorAll('[data-position], [data-module-position]')
        ).find((element) => (
            element.getAttribute('data-position') === String(position)
            || element.getAttribute('data-module-position') === String(position)
        ));

        if (dataContainer) {
            return { container: dataContainer, marker: null };
        }

        const escapedPosition = escapeSelector(position);
        const selectors = [
            `.container-${escapedPosition}`,
            `#${escapedPosition}`,
            `.${escapedPosition}`
        ];

        for (const selector of selectors) {
            try {
                const container = document.querySelector(selector);

                if (container) {
                    return { container, marker: null };
                }
            } catch (error) {
                // Ignore invalid selectors created by unusual custom position names.
            }
        }

        return null;
    };

    const closePanel = (panel) => {
        if (!panel || !panel.classList.contains('show')) {
            return;
        }

        if (window.bootstrap?.Offcanvas) {
            window.bootstrap.Offcanvas.getOrCreateInstance(panel).hide();
            return;
        }

        panel.querySelector('[data-bs-dismiss="offcanvas"]')?.click();
    };

    const updateBackdropState = () => {
        const hasVisiblePanel = Array.from(instances.values()).some(({ panel }) => (
            panel.classList.contains('show')
            || panel.classList.contains('showing')
            || panel.classList.contains('hiding')
        ));

        document.body.classList.toggle(backdropBodyClass, hasVisiblePanel);
    };

    const findModuleWrapper = (content, wrapperClasses) => {
        const classes = Array.isArray(wrapperClasses)
            ? wrapperClasses.filter((className) => typeof className === 'string' && className.trim() !== '')
            : [];

        let element = content.parentElement;

        while (element && element !== document.body && element !== document.documentElement) {
            if (classes.some((className) => element.classList.contains(className))) {
                return element;
            }

            element = element.parentElement;
        }

        // Если шаблон не вывел module chrome или пользователь удалил класс wrapper,
        // переносим внутренний контейнер, сохраняя работоспособность модуля.
        return content;
    };

    const findSourceModule = (options, hostWrapper) => {
        const selectors = [];

        // Prefer the selected module's own suffix. A manual selector may be
        // shared accidentally by another offcanvas instance.
        if (Array.isArray(options.sourceModuleClasses)) {
            options.sourceModuleClasses.forEach((className) => {
                if (typeof className === 'string' && className.trim() !== '') {
                    selectors.push(`.${escapeSelector(className.trim())}`);
                }
            });
        }

        if (Number(options.moduleId) > 0) {
            const moduleId = escapeSelector(options.moduleId);
            selectors.push(
                `[data-module-id="${moduleId}"]`,
                `#module-${moduleId}`,
                `#mod-${moduleId}`
            );
        }

        // Use the configured selector only as a fallback.
        if (options.selector) {
            selectors.push(options.selector);
        }

        for (const selector of selectors) {
            let sources = [];

            try {
                sources = Array.from(document.querySelectorAll(selector));
            } catch (error) {
                console.warn('mod_offcanvas: invalid module selector', selector, error);
                continue;
            }

            for (const source of sources) {
                if (source === hostWrapper || hostWrapper.contains(source)) {
                    continue;
                }

                const wrapper = source.closest(
                    '.sp-module, .moduletable, [data-module-id], [id^="module-"], [id^="mod-"]'
                ) || source;

                // A live source module can be moved by only one instance.
                if (wrapper.dataset.modOffcanvasOwner) {
                    continue;
                }

                return wrapper;
            }
        }

        return null;
    };

    const copyPageContent = (instance) => {
        const { options, content } = instance;
        const target = content.querySelector('[data-offcanvas-copy-target]');

        if (!target || !options.selector) {
            return;
        }

        let sourceElements;

        try {
            sourceElements = options.copyAll
                ? Array.from(document.querySelectorAll(options.selector))
                : [document.querySelector(options.selector)].filter(Boolean);
        } catch (error) {
            console.warn('mod_offcanvas: invalid CSS selector', options.selector, error);
            return;
        }

        target.replaceChildren();

        sourceElements.forEach((source) => {
            if (options.copyParent) {
                target.appendChild(source.cloneNode(true));
                return;
            }

            Array.from(source.childNodes).forEach((node) => {
                target.appendChild(node.cloneNode(true));
            });
        });
    };

    const updateSideButtonPositions = () => {
        ['button-style-left', 'button-style-right'].forEach((position) => {
            const container = document.querySelector(`body > .${position}.mod-offcanvas-buttons`);

            if (!container) {
                return;
            }

            container.style.top = `${(window.innerHeight + container.offsetWidth) / 2}px`;
        });
    };

    const restoreAfterMarker = (element, marker) => {
        if (!element || !marker?.parentNode) {
            return;
        }

        marker.parentNode.insertBefore(element, marker.nextSibling);
    };

    const activate = (instance) => {
        const {
            options,
            wrapper,
            hostMarker,
            button,
            panel,
            body,
            wrapperMarker
        } = instance;

        // Сначала выносим панель из module wrapper. После этого wrapper можно
        // безопасно поместить в .offcanvas-body без циклической вложенности.
        if (panel.parentNode !== document.body) {
            document.body.appendChild(panel);
        }

        if (options.buttonPosition === 'button-style-module') {
            restoreAfterMarker(button, hostMarker);
        } else if (options.buttonPosition === 'button-style-position') {
            const target = findModulePositionTarget(
                options.buttonModulePosition,
                options.buttonPositionAnchor
            );

            if (target?.container) {
                if (target.marker?.parentNode === target.container) {
                    target.container.insertBefore(button, target.marker.nextSibling);
                } else {
                    target.container.appendChild(button);
                }
            } else {
                // If the selected position is not rendered on the current page,
                // keep the button usable in the module's own position.
                restoreAfterMarker(button, hostMarker);
            }
        } else {
            getPositionContainer(options.buttonPosition)?.appendChild(button);
        }

        // Переносим внешний Joomla module wrapper целиком. Вместе с ним в
        // Offcanvas попадают заголовок, module chrome, CSS-классы и контент.
        if (wrapper.parentNode !== body) {
            body.appendChild(wrapper);
        }

        button.classList.remove('d-none');
        instance.active = true;
        updateSideButtonPositions();
    };

    const deactivate = (instance) => {
        const {
            wrapper,
            button,
            panel,
            wrapperMarker,
            buttonMarker,
            panelMarker
        } = instance;

        closePanel(panel);

        restoreAfterMarker(wrapper, wrapperMarker);
        restoreAfterMarker(button, buttonMarker);
        restoreAfterMarker(panel, panelMarker);

        button.classList.add('d-none');
        instance.active = false;
    };

    const update = (instance) => {
        const shouldActivate = window.innerWidth <= Number(instance.options.breakpoint || 0);

        if (shouldActivate && !instance.active) {
            activate(instance);
        } else if (!shouldActivate && instance.active) {
            deactivate(instance);
        }
    };

    const createInstance = (options) => {
        if (!options?.id || instances.has(options.id)) {
            return;
        }

        const content = document.getElementById(options.containerId);
        const button = document.getElementById(options.buttonId);
        const panel = document.getElementById(options.panelId);
        const body = panel?.querySelector('.offcanvas-body');

        if (!content || !button || !panel || !body || !content.parentNode) {
            return;
        }

        const hostWrapper = findModuleWrapper(content, options.wrapperClasses);
        const movesExistingModule = Number(options.contentType) === 0
            && options.moduleMode === 'move';
        const wrapper = movesExistingModule
            ? findSourceModule(options, hostWrapper)
            : hostWrapper;

        if (!wrapper || !wrapper.parentNode || wrapper === panel || wrapper === body) {
            if (movesExistingModule) {
                console.warn(
                    'mod_offcanvas: source module not found. Check the CSS selector:',
                    options.selector
                );
            }

            return;
        }

        if (movesExistingModule) {
            wrapper.dataset.modOffcanvasOwner = String(options.id);
        }

        const wrapperMarker = document.createComment(`mod_offcanvas_wrapper_${options.id}`);
        const hostMarker = wrapper === hostWrapper
            ? wrapperMarker
            : document.createComment(`mod_offcanvas_host_${options.id}`);
        const buttonMarker = document.createComment(`mod_offcanvas_button_${options.id}`);
        const panelMarker = document.createComment(`mod_offcanvas_panel_${options.id}`);

        wrapper.parentNode.insertBefore(wrapperMarker, wrapper);

        if (hostMarker !== wrapperMarker) {
            hostWrapper.parentNode?.insertBefore(hostMarker, hostWrapper);
            hostWrapper.classList.add('mod-offcanvas-host-only');
        }

        button.parentNode?.insertBefore(buttonMarker, button);
        panel.parentNode?.insertBefore(panelMarker, panel);

        const instance = {
            options,
            content,
            wrapper,
            hostWrapper,
            hostMarker,
            button,
            panel,
            body,
            wrapperMarker,
            buttonMarker,
            panelMarker,
            active: false
        };

        instances.set(options.id, instance);

        // Bootstrap inserts the backdrop dynamically. Mark the body before
        // insertion so the module stylesheet always keeps it below the panel.
        panel.addEventListener('show.bs.offcanvas', () => {
            document.body.classList.add(backdropBodyClass);
        });
        panel.addEventListener('hidden.bs.offcanvas', updateBackdropState);

        if (Number(options.contentType) === 1) {
            copyPageContent(instance);
        }

        update(instance);
    };

    const initialise = () => {
        const optionSets = [];

        document.querySelectorAll('script.mod-offcanvas-options[type="application/json"]').forEach((element) => {
            try {
                optionSets.push(JSON.parse(element.textContent || '{}'));
            } catch (error) {
                console.warn('mod_offcanvas: invalid module options', error);
            }
        });

        // Exact source classes must claim their modules before instances that
        // only have a generic or stale selector saved in their settings.
        optionSets.sort((left, right) => {
            const priority = (options) => (
                Number(options.contentType) === 0 && Array.isArray(options.sourceModuleClasses)
                    ? options.sourceModuleClasses.length
                    : 0
            );

            return priority(right) - priority(left);
        });

        optionSets.forEach(createInstance);

        updateSideButtonPositions();
    };

    let resizeTimer;
    window.addEventListener('resize', () => {
        window.clearTimeout(resizeTimer);
        resizeTimer = window.setTimeout(() => {
            instances.forEach(update);
            updateSideButtonPositions();
        }, 80);
    });

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initialise, { once: true });
    } else {
        initialise();
    }
})();
