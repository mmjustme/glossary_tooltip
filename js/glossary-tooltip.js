/**
 * @file
 * Accessible desktop, mobile, and keyboard behavior for glossary tooltips.
 */

((Drupal, once) => {
  const VIEWPORT_PADDING = 12;

  /**
   * Adjusts popup placement so it stays within the viewport edges.
   *
   * @param {HTMLElement} popup
   *   The tooltip popup element.
   */
  function positionPopup(popup) {
    popup.classList.remove('glossary-tooltip__popup--below');
    popup.style.removeProperty('--glossary-tooltip-shift');

    const rect = popup.getBoundingClientRect();

    if (rect.top < VIEWPORT_PADDING) {
      popup.classList.add('glossary-tooltip__popup--below');
    }

    let shift = 0;
    if (rect.left < VIEWPORT_PADDING) {
      shift = VIEWPORT_PADDING - rect.left;
    } else if (rect.right > window.innerWidth - VIEWPORT_PADDING) {
      shift = window.innerWidth - VIEWPORT_PADDING - rect.right;
    }

    if (shift !== 0) {
      popup.style.setProperty(
        '--glossary-tooltip-shift',
        `${Math.round(shift)}px`,
      );
    }
  }

  /**
   * Closes a single glossary tooltip wrapper.
   *
   * @param {HTMLElement} wrapper
   *   The .glossary-tooltip element.
   */
  function closeTooltip(wrapper) {
    const trigger = wrapper.querySelector('.glossary-tooltip__trigger');
    const popup = wrapper.querySelector('.glossary-tooltip__popup');

    if (trigger) {
      trigger.setAttribute('aria-expanded', 'false');
    }

    if (popup) {
      popup.hidden = true;
      popup.classList.remove('glossary-tooltip__popup--below');
      popup.style.removeProperty('--glossary-tooltip-shift');
    }

    delete wrapper.dataset.pinned;
  }

  /**
   * Closes all open glossary tooltips, optionally skipping one.
   *
   * @param {HTMLElement|null} exceptWrapper
   *   Optional wrapper element to leave open.
   */
  function closeAllTooltips(exceptWrapper = null) {
    document
      .querySelectorAll('.glossary-tooltip__trigger[aria-expanded="true"]')
      .forEach((trigger) => {
        const wrapper = trigger.closest('.glossary-tooltip');
        if (wrapper && wrapper !== exceptWrapper) {
          closeTooltip(wrapper);
        }
      });
  }

  /**
   * Opens a glossary tooltip wrapper and updates its viewport positioning.
   *
   * @param {HTMLElement} wrapper
   *   The .glossary-tooltip element.
   * @param {boolean} pin
   *   Whether the tooltip should stay pinned open on mouseleave.
   */
  function openTooltip(wrapper, pin = false) {
    const trigger = wrapper.querySelector('.glossary-tooltip__trigger');
    const popup = wrapper.querySelector('.glossary-tooltip__popup');

    if (!trigger || !popup) {
      return;
    }

    closeAllTooltips(wrapper);

    if (pin) {
      wrapper.dataset.pinned = 'true';
    }

    popup.hidden = false;
    trigger.setAttribute('aria-expanded', 'true');
    positionPopup(popup);
  }

  Drupal.behaviors.glossaryTooltip = {
    attach(context) {
      once('glossary-tooltip-global', 'html').forEach(() => {
        document.addEventListener('click', (event) => {
          if (
            !(event.target instanceof Element) ||
            !event.target.closest('.glossary-tooltip')
          ) {
            closeAllTooltips();
          }
        });

        document.addEventListener('keydown', (event) => {
          if (event.key !== 'Escape') {
            return;
          }

          const openTriggers = document.querySelectorAll(
            '.glossary-tooltip__trigger[aria-expanded="true"]',
          );
          if (openTriggers.length === 0) {
            return;
          }

          let focusTarget = null;
          openTriggers.forEach((trigger) => {
            const wrapper = trigger.closest('.glossary-tooltip');
            if (!wrapper) {
              return;
            }
            if (wrapper.contains(document.activeElement)) {
              focusTarget = trigger;
            } else if (!focusTarget) {
              focusTarget = trigger;
            }
            closeTooltip(wrapper);
          });

          if (focusTarget instanceof HTMLElement) {
            const wrapper = focusTarget.closest('.glossary-tooltip');
            if (wrapper) {
              wrapper.dataset.suppressFocus = 'true';
            }
            focusTarget.focus();
          }
        });
      });

      once('glossary-tooltip', '.glossary-tooltip', context).forEach(
        (wrapper) => {
          const trigger = wrapper.querySelector('.glossary-tooltip__trigger');
          const popup = wrapper.querySelector('.glossary-tooltip__popup');

          if (!trigger || !popup) {
            return;
          }

          wrapper.addEventListener('mouseenter', () => {
            openTooltip(wrapper, wrapper.dataset.pinned === 'true');
          });

          wrapper.addEventListener('mouseleave', () => {
            if (
              wrapper.dataset.pinned !== 'true' &&
              !wrapper.contains(document.activeElement)
            ) {
              closeTooltip(wrapper);
            }
          });

          trigger.addEventListener('click', (event) => {
            event.stopPropagation();

            if (!popup.hidden && wrapper.dataset.pinned === 'true') {
              closeTooltip(wrapper);
            } else {
              openTooltip(wrapper, true);
            }
          });

          wrapper.addEventListener('focusin', () => {
            if (wrapper.dataset.suppressFocus === 'true') {
              delete wrapper.dataset.suppressFocus;
              return;
            }
            openTooltip(wrapper, wrapper.dataset.pinned === 'true');
          });

          wrapper.addEventListener('focusout', (event) => {
            const nextFocused = event.relatedTarget;
            if (
              !(nextFocused instanceof Node) ||
              !wrapper.contains(nextFocused)
            ) {
              closeTooltip(wrapper);
            }
          });
        },
      );
    },
  };
})(Drupal, once);
