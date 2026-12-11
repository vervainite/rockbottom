/* RockBottom interactions — no inline scripts, CSP friendly. */
(function () {
  'use strict';

  var peso = function (value) {
    return '\u20B1' + Number(value || 0).toLocaleString('en-PH', {
      minimumFractionDigits: 2,
      maximumFractionDigits: 2
    });
  };

  function onReady(fn) {
    if (document.readyState === 'loading') {
      document.addEventListener('DOMContentLoaded', fn);
    } else {
      fn();
    }
  }

  onReady(function () {
    /* ---- Sticky header state ------------------------------------------- */
    var header = document.getElementById('siteHeader');
    if (header) {
      var updateHeader = function () {
        header.classList.toggle('is-scrolled', window.scrollY > 8);
      };
      updateHeader();
      window.addEventListener('scroll', updateHeader, { passive: true });
    }

    /* ---- Nav location indicator ---------------------------------------- */
    (function initNavSpy() {
      var nav = document.querySelector('.main-nav');
      if (!nav) return;
      var links = Array.prototype.slice.call(nav.querySelectorAll('a'));
      var sections = ['shop', 'about', 'contact'].map(function (id) {
        return { id: id, el: document.getElementById(id) };
      }).filter(function (section) { return section.el; });
      if (!sections.length) return;

      var lockedId = '';
      var lockedUntil = 0;

      var setActive = function (id) {
        links.forEach(function (link) {
          var target = (link.getAttribute('href') || '').split('#')[1] || 'home';
          link.classList.toggle('is-active', target === id);
        });
      };

      var update = function () {
        if (lockedId && Date.now() < lockedUntil) {
          setActive(lockedId);
          return;
        }
        lockedId = '';
        var offset = (header ? header.offsetHeight : 80) + 24;
        var atBottom = window.innerHeight + window.scrollY >= document.documentElement.scrollHeight - 2;
        var current = 'home';
        sections.forEach(function (section) {
          var rect = section.el.getBoundingClientRect();
          if (rect.top <= offset && rect.bottom > offset) current = section.id;
        });
        if (atBottom) current = sections[sections.length - 1].id;
        setActive(current);
      };

      var closeDrawer = function () {
        var drawer = document.getElementById('mobileNav');
        if (!drawer || !drawer.classList.contains('show') || !window.bootstrap) return;
        var instance = window.bootstrap.Offcanvas.getInstance(drawer);
        if (instance) instance.hide();
      };

      var onNavClick = function (event) {
        if (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
        var link = event.currentTarget;
        var href = link.getAttribute('href') || '';
        var hash = href.split('#')[1] || '';
        var target = hash ? document.getElementById(hash) : null;
        if (hash && !target) return;
        event.preventDefault();
        lockedId = hash || 'home';
        lockedUntil = Date.now() + 1400;
        setActive(lockedId);
        if (history.pushState) history.pushState(null, '', href);
        closeDrawer();
        if (target) {
          target.scrollIntoView({ block: 'start' });
        } else {
          window.scrollTo({ top: 0 });
        }
      };

      var navLinks = links.concat(Array.prototype.slice.call(document.querySelectorAll('.mobile-nav__links a')));
      navLinks.forEach(function (link) { link.addEventListener('click', onNavClick); });

      update();
      window.addEventListener('scroll', update, { passive: true });
      window.addEventListener('resize', update);
      window.addEventListener('hashchange', update);
      window.addEventListener('popstate', update);
    })();

    /* ---- Password visibility toggles ----------------------------------- */
    document.addEventListener('click', function (event) {
      var toggle = event.target.closest('[data-password-toggle]');
      if (!toggle) return;
      var field = toggle.closest('.password-field');
      var input = field ? field.querySelector('input') : null;
      if (!input) return;
      var show = input.type === 'password';
      input.type = show ? 'text' : 'password';
      toggle.setAttribute('aria-pressed', show ? 'true' : 'false');
      toggle.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
    });

    /* ---- Flash alerts -------------------------------------------------- */
    document.addEventListener('click', function (event) {
      var dismiss = event.target.closest('[data-dismiss-alert]');
      if (!dismiss) return;
      var alert = dismiss.closest('.rb-alert');
      if (alert) alert.remove();
    });

    /* ---- Confirmation dialogs ----------------------------------------- */
    document.addEventListener('submit', function (event) {
      var form = event.target;
      var trigger = event.submitter || form.querySelector('[data-confirm]');
      if (!trigger || !trigger.dataset.confirm) return;
      if (!window.confirm(trigger.dataset.confirm)) {
        event.preventDefault();
      }
    });

    /* ---- Quantity steppers -------------------------------------------- */
    document.addEventListener('click', function (event) {
      var step = event.target.closest('[data-step]');
      if (!step) return;
      var stepper = step.closest('[data-stepper]');
      var input = stepper && stepper.querySelector('input[type="number"]');
      if (!input || input.disabled) return;
      event.preventDefault();
      var min = parseInt(input.min, 10);
      var max = parseInt(input.max, 10);
      if (!Number.isFinite(min)) min = 1;
      if (!Number.isFinite(max) || max < min) max = min;
      var next = (parseInt(input.value, 10) || min) + parseInt(step.dataset.step, 10);
      next = Math.max(min, Math.min(max, next));
      input.value = String(next);
      input.dispatchEvent(new Event('change', { bubbles: true }));
    });

    document.addEventListener('change', function (event) {
      var input = event.target;
      if (!input.matches('[data-stepper] input[type="number"]')) return;
      var min = parseInt(input.min, 10);
      var max = parseInt(input.max, 10);
      if (!Number.isFinite(min)) min = 1;
      if (!Number.isFinite(max) || max < min) max = min;
      var value = parseInt(input.value, 10);
      if (!Number.isFinite(value)) value = min;
      input.value = String(Math.max(min, Math.min(max, value)));
    });

    /* ---- Search trigger ------------------------------------------------ */
    document.querySelectorAll('[data-search-trigger]').forEach(function (trigger) {
      trigger.addEventListener('click', function (event) {
        var search = document.getElementById('catalogSearch');
        if (!search) return;
        event.preventDefault();
        var shop = document.getElementById('shop');
        if (shop) shop.scrollIntoView({ behavior: 'smooth', block: 'start' });
        window.setTimeout(function () {
          search.focus({ preventScroll: true });
        }, 350);
      });
    });

    /* ---- Catalog ------------------------------------------------------- */
    (function initCatalog() {
      var shop = document.getElementById('shop');
      var grid = document.getElementById('productGrid');
      if (!shop || !grid) return;

      var cards = Array.prototype.slice.call(grid.querySelectorAll('[data-product-card]'));
      var search = document.getElementById('catalogSearch');
      var category = document.getElementById('catalogCategory');
      var sort = document.getElementById('catalogSort');
      var reset = document.getElementById('catalogReset');
      var resetEmpty = document.getElementById('catalogResetEmpty');
      var empty = document.getElementById('catalogEmpty');
      var count = document.getElementById('catalogCount');

      var products = [];
      try {
        products = JSON.parse(shop.dataset.products || '[]');
      } catch (error) {
        products = [];
      }
      var byId = new Map();
      products.forEach(function (product) {
        byId.set(Number(product.id), product);
      });
      window.rbProducts = products;
      window.rbProductMap = byId;

      function apply() {
        var query = search ? search.value.trim().toLowerCase() : '';
        var selected = category ? category.value : '';
        var order = sort ? sort.value : 'newest';
        var visible = 0;

        cards.forEach(function (card) {
          var matchesSearch = !query || (card.dataset.search || '').indexOf(query) !== -1;
          var matchesCategory = !selected || card.dataset.category === selected;
          var show = matchesSearch && matchesCategory;
          card.classList.toggle('is-filtered', !show);
          if (show) visible += 1;
        });

        var sorted = cards.slice().sort(function (a, b) {
          if (order === 'price-asc') {
            return parseFloat(a.dataset.price) - parseFloat(b.dataset.price);
          }
          if (order === 'price-desc') {
            return parseFloat(b.dataset.price) - parseFloat(a.dataset.price);
          }
          return parseInt(b.dataset.newest, 10) - parseInt(a.dataset.newest, 10);
        });
        var fragment = document.createDocumentFragment();
        sorted.forEach(function (card) { fragment.appendChild(card); });
        grid.appendChild(fragment);

        if (count) {
          count.textContent = visible === 1
            ? 'Showing 1 treasure'
            : 'Showing ' + visible + ' treasures';
        }
        if (empty) empty.hidden = visible !== 0;
        if (reset) {
          reset.hidden = !(query || selected || order !== 'newest');
        }
      }

      function clear() {
        if (search) search.value = '';
        if (category) category.value = '';
        if (sort) sort.value = 'newest';
        apply();
        if (search) search.focus({ preventScroll: true });
      }

      var debounce;
      if (search) {
        search.addEventListener('input', function () {
          window.clearTimeout(debounce);
          debounce = window.setTimeout(apply, 90);
        });
      }
      if (category) category.addEventListener('change', apply);
      if (sort) sort.addEventListener('change', apply);
      if (reset) reset.addEventListener('click', clear);
      if (resetEmpty) resetEmpty.addEventListener('click', clear);

      apply();

      /* ---- Product details modal -------------------------------------- */
      var modalEl = document.getElementById('productModal');
      if (!modalEl || !window.bootstrap) return;

      var modalImage = document.getElementById('modalImage');
      var modalCategory = document.getElementById('modalCategory');
      var modalTitle = document.getElementById('productModalTitle');
      var modalDescription = document.getElementById('modalDescription');
      var modalPrice = document.getElementById('modalPrice');
      var modalStock = document.getElementById('modalStock');
      var modalProductId = document.getElementById('modalProductId');
      var modalQty = document.getElementById('modalQty');
      var modalAdd = document.getElementById('modalAdd');

      modalEl.addEventListener('show.bs.modal', function (event) {
        var trigger = event.relatedTarget;
        if (!trigger) return;
        var product = byId.get(Number(trigger.dataset.productId));
        if (!product) return;

        var stock = Math.max(0, parseInt(product.stock, 10) || 0);
        if (modalImage) {
          modalImage.src = product.image;
          modalImage.alt = product.name + ' collectible';
        }
        if (modalCategory) modalCategory.textContent = product.category || 'Collectible';
        if (modalTitle) modalTitle.textContent = product.name;
        if (modalDescription) modalDescription.textContent = product.description;
        if (modalPrice) modalPrice.textContent = peso(product.price);
        if (modalStock) {
          modalStock.textContent = stock > 0
            ? 'In stock \u00B7 ' + stock + ' available'
            : 'Sold out \u00B7 restocking soon';
        }
        if (modalProductId) modalProductId.value = String(product.id);
        if (modalQty) {
          modalQty.max = String(Math.max(1, Math.min(stock || 1, 10)));
          modalQty.value = '1';
          modalQty.disabled = stock < 1;
        }
        if (modalAdd) {
          modalAdd.disabled = stock < 1;
          modalAdd.textContent = stock < 1 ? 'Sold out' : 'Add to bag';
        }
      });
    })();

    /* ---- Reveal on scroll --------------------------------------------- */
    var reveals = document.querySelectorAll('.reveal');
    if (reveals.length) {
      if (!('IntersectionObserver' in window)) {
        reveals.forEach(function (el) { el.classList.add('is-visible'); });
      } else {
        var observer = new IntersectionObserver(function (entries) {
          entries.forEach(function (entry) {
            if (entry.isIntersecting) {
              entry.target.classList.add('is-visible');
              observer.unobserve(entry.target);
            }
          });
        }, { threshold: 0.12, rootMargin: '0px 0px -40px' });
        reveals.forEach(function (el) { observer.observe(el); });
      }
    }

    /* ---- Admin sidebar ------------------------------------------------- */
    var adminSidebar = document.getElementById('adminSidebar');
    var adminBackdrop = document.querySelector('.admin-backdrop');
    var adminOpeners = document.querySelectorAll('[data-admin-menu]');
    if (adminSidebar && adminOpeners.length) {
      var setAdminOpen = function (open) {
        adminSidebar.classList.toggle('is-open', open);
        if (adminBackdrop) adminBackdrop.hidden = !open;
        adminOpeners.forEach(function (button) {
          if (button.hasAttribute('aria-expanded')) {
            button.setAttribute('aria-expanded', open ? 'true' : 'false');
          }
        });
      };
      adminOpeners.forEach(function (button) {
        button.addEventListener('click', function () {
          setAdminOpen(!adminSidebar.classList.contains('is-open'));
        });
      });
      document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && adminSidebar.classList.contains('is-open')) {
          setAdminOpen(false);
        }
      });
      window.addEventListener('resize', function () {
        if (window.innerWidth > 1024) setAdminOpen(false);
      });
    }

    /* ---- Collector card ------------------------------------------------ */
    (function initCollectorCard() {
      var card = document.querySelector('[data-collector-card]');
      if (!card) return;

      var flip = document.querySelector('[data-card-flip]');
      var reduce = window.matchMedia('(prefers-reduced-motion: reduce)');
      var finePoint = window.matchMedia('(hover: hover) and (pointer: fine)');
      var tiltFrame = 0;

      function setFlipped(on) {
        card.classList.toggle('is-flipped', on);
        card.style.removeProperty('--tilt-x');
        card.style.removeProperty('--tilt-y');
        if (flip) {
          flip.setAttribute('aria-pressed', on ? 'true' : 'false');
          flip.textContent = on ? 'Flip back' : 'Flip card';
        }
      }

      function toggle() {
        setFlipped(!card.classList.contains('is-flipped'));
      }

      if (flip) flip.addEventListener('click', toggle);
      card.addEventListener('click', function (event) {
        if (event.target.closest('a, button')) return;
        toggle();
      });

      var resetTilt = function () {
        window.cancelAnimationFrame(tiltFrame);
        card.style.removeProperty('--tilt-x');
        card.style.removeProperty('--tilt-y');
      };

      card.addEventListener('pointermove', function (event) {
        if (reduce.matches || !finePoint.matches || card.classList.contains('is-flipped')) return;
        var rect = card.getBoundingClientRect();
        if (!rect.width || !rect.height) return;
        var px = (event.clientX - rect.left) / rect.width;
        var py = (event.clientY - rect.top) / rect.height;
        window.cancelAnimationFrame(tiltFrame);
        tiltFrame = window.requestAnimationFrame(function () {
          card.style.setProperty('--tilt-y', ((px - 0.5) * 12).toFixed(2) + 'deg');
          card.style.setProperty('--tilt-x', ((0.5 - py) * 10).toFixed(2) + 'deg');
          card.style.setProperty('--shine-x', (px * 100).toFixed(1) + '%');
          card.style.setProperty('--shine-y', (py * 100).toFixed(1) + '%');
        });
      });
      card.addEventListener('pointerleave', resetTilt);
      card.addEventListener('blur', resetTilt);

      var styleInputs = Array.prototype.slice.call(document.querySelectorAll('[data-card-style]'));
      var skins = styleInputs.map(function (input) { return input.value; });
      var styleName = document.querySelector('[data-card-style-name]');
      var styleLabel = document.querySelector('[data-card-style-label]');

      function applyStyle(input) {
        styleInputs.forEach(function (radio) {
          var swatch = radio.closest('.card-swatch');
          if (swatch) swatch.classList.toggle('is-selected', radio.checked);
        });
        skins.forEach(function (skin) {
          card.classList.toggle('is-' + skin, input.value === skin);
        });
        var swatch = input.closest('.card-swatch');
        var labelNode = swatch ? swatch.querySelector('strong') : null;
        var label = labelNode ? labelNode.textContent : input.value;
        if (styleName) styleName.textContent = label;
        if (styleLabel) styleLabel.textContent = label;
      }

      styleInputs.forEach(function (input) {
        input.addEventListener('change', function () {
          if (input.checked) applyStyle(input);
        });
      });
      var checkedSkin = document.querySelector('[data-card-style]:checked');
      if (checkedSkin) applyStyle(checkedSkin);

      var nameInput = document.querySelector('[data-card-name-input]');
      var nameNode = document.querySelector('[data-card-name]');
      var bioInput = document.querySelector('[data-card-bio-input]');
      var bioNode = document.querySelector('[data-card-bio]');
      var bioCount = document.querySelector('[data-bio-count]');
      var initialsNode = document.querySelector('[data-card-initials]');
      var houseBio = 'Collecting small strange things from the bottom of the pond.';

      function initialsOf(value) {
        var parts = String(value || '').trim().split(/\s+/).filter(Boolean);
        if (!parts.length) return '?';
        var first = parts[0].charAt(0);
        var last = parts.length > 1 ? parts[parts.length - 1].charAt(0) : '';
        return (first + last).toUpperCase();
      }

      if (nameInput) {
        nameInput.addEventListener('input', function () {
          var value = nameInput.value.trim();
          if (nameNode) nameNode.textContent = value || 'Your name';
          if (initialsNode && !initialsNode.hidden) initialsNode.textContent = initialsOf(value);
        });
      }

      if (bioInput) {
        bioInput.addEventListener('input', function () {
          var value = bioInput.value.trim();
          if (bioNode) bioNode.textContent = value || houseBio;
          if (bioCount) bioCount.textContent = String(bioInput.value.length);
        });
      }

      var avatarImage = document.querySelector('[data-card-avatar]');
      var avatarThumbImage = document.querySelector('[data-avatar-thumb-img]');
      var avatarThumbInitials = document.querySelector('[data-avatar-thumb-initials]');
      var sideAvatarImage = document.querySelector('[data-side-avatar-img]');
      var sideAvatarInitials = document.querySelector('[data-side-avatar-initials]');
      var avatarInput = document.querySelector('[data-avatar-input]');
      var avatarRemove = document.querySelector('[data-avatar-remove]');
      var originalAvatar = avatarImage && avatarImage.getAttribute('src') ? avatarImage.getAttribute('src') : '';

      function readPreview(file, done) {
        var reader = new FileReader();
        reader.onload = function () {
          if (typeof reader.result === 'string') done(reader.result);
        };
        reader.readAsDataURL(file);
      }

      function formatBytes(bytes) {
        if (bytes >= 1048576) return (Math.round(bytes / 104857.6) / 10) + ' MB';
        return Math.max(1, Math.round(bytes / 1024)) + ' KB';
      }

      function acceptsSize(input) {
        var node = input.closest('.upload-field__body');
        var error = node ? node.querySelector('[data-upload-error]') : null;
        var max = parseInt(input.getAttribute('data-max-bytes'), 10) || 0;
        var file = input.files && input.files[0];
        if (!error || !file || !max) {
          if (error) {
            error.hidden = true;
            error.textContent = '';
          }
          return true;
        }
        if (file.size > max) {
          error.textContent = 'That image is ' + formatBytes(file.size) + '. The limit is ' + formatBytes(max) + ', so pick a smaller file.';
          error.hidden = false;
          input.value = '';
          return false;
        }
        error.hidden = true;
        error.textContent = '';
        return true;
      }

      function showAvatar(src) {
        var has = !!src;
        if (avatarImage) {
          if (has) {
            avatarImage.src = src;
            avatarImage.hidden = false;
          } else {
            avatarImage.hidden = true;
            avatarImage.removeAttribute('src');
          }
        }
        if (initialsNode) initialsNode.hidden = has;
        if (avatarThumbImage) {
          if (has) {
            avatarThumbImage.src = src;
            avatarThumbImage.hidden = false;
          } else {
            avatarThumbImage.hidden = true;
            avatarThumbImage.removeAttribute('src');
          }
        }
        if (avatarThumbInitials) avatarThumbInitials.hidden = has;
        if (sideAvatarImage) {
          if (has) {
            sideAvatarImage.src = src;
            sideAvatarImage.hidden = false;
          } else {
            sideAvatarImage.hidden = true;
            sideAvatarImage.removeAttribute('src');
          }
        }
        if (sideAvatarInitials) sideAvatarInitials.hidden = has;
      }

      var pendingAvatarFile = null;
      var pendingAvatarPreview = originalAvatar;

      function scrollAfterPick() {
        if (!avatarInput || avatarInput.dataset.pickSource !== 'dock') return;
        var studio = document.getElementById('card-studio');
        if (studio && studio.scrollIntoView) {
          studio.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
        delete avatarInput.dataset.pickSource;
      }

      var cropDialog = document.querySelector('[data-avatar-crop]');
      var cropViewport = cropDialog ? cropDialog.querySelector('[data-crop-viewport]') : null;
      var cropImage = cropDialog ? cropDialog.querySelector('[data-crop-image]') : null;
      var cropZoom = cropDialog ? cropDialog.querySelector('[data-crop-zoom]') : null;
      var cropApply = cropDialog ? cropDialog.querySelector('[data-crop-apply]') : null;
      var canCrop = !!(cropDialog && cropViewport && cropImage && cropZoom && cropApply
        && window.DataTransfer && typeof cropDialog.showModal === 'function'
        && HTMLCanvasElement.prototype.toBlob);
      var cropState = { base: 1, scale: 1, tx: 0, ty: 0 };
      var cropDrag = null;

      function cropClamp() {
        var size = cropViewport.clientWidth;
        var minX = size - cropImage.naturalWidth * cropState.scale;
        var minY = size - cropImage.naturalHeight * cropState.scale;
        cropState.tx = Math.min(0, Math.max(Math.min(0, minX), cropState.tx));
        cropState.ty = Math.min(0, Math.max(Math.min(0, minY), cropState.ty));
      }

      function cropPaint() {
        cropImage.style.transform = 'translate(' + cropState.tx + 'px,' + cropState.ty + 'px) scale(' + cropState.scale + ')';
      }

      function cropFit() {
        var size = cropViewport.clientWidth;
        var nw = cropImage.naturalWidth;
        var nh = cropImage.naturalHeight;
        if (!size || !nw || !nh) return;
        cropState.base = Math.max(size / nw, size / nh);
        cropState.scale = cropState.base;
        cropState.tx = (size - nw * cropState.base) / 2;
        cropState.ty = (size - nh * cropState.base) / 2;
        cropZoom.value = '1';
        cropPaint();
      }

      function cropOpen(file) {
        if (avatarInput) avatarInput.value = '';
        readPreview(file, function (src) {
          cropImage.removeAttribute('src');
          cropImage.onload = function () {
            if (!cropDialog.open) cropDialog.showModal();
            cropFit();
            cropApply.focus();
          };
          cropImage.src = src;
        });
      }

      function cropTeardown() {
        if (cropDialog.open) cropDialog.close();
        cropImage.removeAttribute('src');
      }

      function avatarSelectionRestore() {
        if (pendingAvatarFile) {
          var list = new DataTransfer();
          list.items.add(pendingAvatarFile);
          avatarInput.files = list.files;
        } else {
          avatarInput.value = '';
        }
        showAvatar(pendingAvatarPreview);
      }

      function cropCancel() {
        cropTeardown();
        avatarSelectionRestore();
      }

      function avatarCommit(file, src) {
        pendingAvatarFile = file;
        pendingAvatarPreview = src;
        if (avatarRemove) avatarRemove.checked = false;
        showAvatar(src);
        scrollAfterPick();
      }

      function cropApplyNow() {
        var size = cropViewport.clientWidth;
        var sw = size / cropState.scale;
        var sx = -cropState.tx / cropState.scale;
        var sy = -cropState.ty / cropState.scale;
        var out = Math.max(200, Math.min(900, Math.round(sw)));
        var canvas = document.createElement('canvas');
        canvas.width = out;
        canvas.height = out;
        var ctx = canvas.getContext('2d');
        ctx.imageSmoothingQuality = 'high';
        ctx.drawImage(cropImage, sx, sy, sw, sw, 0, 0, out, out);

        var finish = function (blob) {
          if (!blob) return;
          var ext = blob.type === 'image/png' ? 'png' : 'webp';
          var file = new File([blob], 'avatar-' + Date.now() + '.' + ext, { type: blob.type });
          var list = new DataTransfer();
          list.items.add(file);
          avatarInput.files = list.files;
          readPreview(file, function (src) {
            avatarCommit(file, src);
            cropTeardown();
          });
        };

        canvas.toBlob(function (blob) {
          if (blob) {
            finish(blob);
          } else {
            canvas.toBlob(finish, 'image/png');
          }
        }, 'image/webp', 0.9);
      }

      if (canCrop) {
        cropZoom.addEventListener('input', function () {
          if (!cropImage.naturalWidth) return;
          var size = cropViewport.clientWidth;
          var next = cropState.base * (parseFloat(cropZoom.value) || 1);
          var cx = (size / 2 - cropState.tx) / cropState.scale;
          var cy = (size / 2 - cropState.ty) / cropState.scale;
          cropState.scale = next;
          cropState.tx = size / 2 - cx * next;
          cropState.ty = size / 2 - cy * next;
          cropClamp();
          cropPaint();
        });

        cropViewport.addEventListener('pointerdown', function (event) {
          if (!cropImage.naturalWidth) return;
          cropDrag = { id: event.pointerId, x: event.clientX, y: event.clientY, tx: cropState.tx, ty: cropState.ty };
          cropViewport.setPointerCapture(event.pointerId);
          cropViewport.classList.add('is-dragging');
        });
        cropViewport.addEventListener('pointermove', function (event) {
          if (!cropDrag || event.pointerId !== cropDrag.id) return;
          cropState.tx = cropDrag.tx + (event.clientX - cropDrag.x);
          cropState.ty = cropDrag.ty + (event.clientY - cropDrag.y);
          cropClamp();
          cropPaint();
        });
        var endCropDrag = function (event) {
          if (!cropDrag || (event && event.pointerId !== cropDrag.id)) return;
          cropDrag = null;
          cropViewport.classList.remove('is-dragging');
        };
        cropViewport.addEventListener('pointerup', endCropDrag);
        cropViewport.addEventListener('pointercancel', endCropDrag);

        cropViewport.addEventListener('keydown', function (event) {
          if (!cropImage.naturalWidth) return;
          var step = event.shiftKey ? 24 : 8;
          var handled = true;
          if (event.key === 'ArrowLeft') {
            cropState.tx += step;
          } else if (event.key === 'ArrowRight') {
            cropState.tx -= step;
          } else if (event.key === 'ArrowUp') {
            cropState.ty += step;
          } else if (event.key === 'ArrowDown') {
            cropState.ty -= step;
          } else {
            var zoom = parseFloat(cropZoom.value) || 1;
            if (event.key === '+' || event.key === '=') {
              cropZoom.value = String(Math.min(3, zoom + 0.1));
            } else if (event.key === '-') {
              cropZoom.value = String(Math.max(1, zoom - 0.1));
            } else {
              handled = false;
            }
            if (handled) cropZoom.dispatchEvent(new Event('input'));
          }
          if (!handled) return;
          event.preventDefault();
          cropClamp();
          cropPaint();
        });

        cropDialog.querySelectorAll('[data-crop-cancel]').forEach(function (button) {
          button.addEventListener('click', cropCancel);
        });
        cropDialog.addEventListener('cancel', function (event) {
          event.preventDefault();
          cropCancel();
        });
        cropDialog.addEventListener('keydown', function (event) {
          if (event.key === 'Escape') {
            event.preventDefault();
            cropCancel();
          }
        });
        cropApply.addEventListener('click', cropApplyNow);
      }

      if (avatarInput) {
        avatarInput.addEventListener('change', function () {
          var file = avatarInput.files && avatarInput.files[0];
          if (!file) {
            showAvatar(avatarRemove && avatarRemove.checked ? '' : pendingAvatarPreview);
            return;
          }
          if (!acceptsSize(avatarInput)) {
            showAvatar(avatarRemove && avatarRemove.checked ? '' : pendingAvatarPreview);
            return;
          }
          if (canCrop) {
            cropOpen(file);
            return;
          }
          readPreview(file, function (src) {
            avatarCommit(file, src);
          });
        });
      }
      document.querySelectorAll('[data-avatar-picker]').forEach(function (picker) {
        if (!avatarInput) return;
        picker.addEventListener('click', function () {
          avatarInput.dataset.pickSource = 'dock';
        });
        picker.addEventListener('keydown', function (event) {
          if (event.key === 'Enter' || event.key === ' ') {
            event.preventDefault();
            avatarInput.dataset.pickSource = 'dock';
            avatarInput.click();
          }
        });
      });
      if (avatarRemove) {
        avatarRemove.addEventListener('change', function () {
          if (avatarRemove.checked) {
            if (avatarInput) avatarInput.value = '';
            pendingAvatarFile = null;
            pendingAvatarPreview = '';
            showAvatar('');
          } else if (avatarInput && !avatarInput.files.length) {
            pendingAvatarPreview = originalAvatar;
            showAvatar(originalAvatar);
          }
        });
      }

      var cover = document.querySelector('[data-card-cover]');
      var coverThumb = document.querySelector('[data-cover-thumb]');
      var coverInput = document.querySelector('[data-cover-input]');
      var coverRemove = document.querySelector('[data-cover-remove]');
      var originalCover = '';
      if (cover) {
        var currentCover = cover.style.backgroundImage || '';
        var coverMatch = currentCover.match(/^url\(["']?(.*?)["']?\)$/);
        if (coverMatch) originalCover = coverMatch[1];
      }
      function showCover(url) {
        var value = url ? 'url("' + url.replace(/"/g, '%22') + '")' : '';
        if (cover) cover.style.backgroundImage = value;
        if (coverThumb) coverThumb.style.backgroundImage = value;
      }

      if (coverInput) {
        coverInput.addEventListener('change', function () {
          var file = coverInput.files && coverInput.files[0];
          if (!file) {
            showCover(coverRemove && coverRemove.checked ? '' : originalCover);
            return;
          }
          if (!acceptsSize(coverInput)) {
            showCover(coverRemove && coverRemove.checked ? '' : originalCover);
            return;
          }
          readPreview(file, showCover);
          if (coverRemove) coverRemove.checked = false;
        });
      }
      if (coverRemove) {
        coverRemove.addEventListener('change', function () {
          if (coverRemove.checked) {
            if (coverInput) coverInput.value = '';
            showCover('');
          } else if (coverInput && !coverInput.files.length) {
            showCover(originalCover);
          }
        });
      }
    })();

    /* ---- Payment option highlight ------------------------------------- */
    document.querySelectorAll('.payment-option input[type="radio"]').forEach(function (radio) {
      radio.addEventListener('change', function () {
        document.querySelectorAll('.payment-option').forEach(function (option) {
          option.classList.toggle('is-selected', !!option.querySelector('input:checked'));
        });
      });
    });
  });
})();
