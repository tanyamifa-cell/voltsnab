/* ==========================================================================
   «ВольтСнаб» — интерфейс сайта, кабинетов и живая синхронизация с 1С
   ========================================================================== */

(function () {
  "use strict";

  var doc = document;
  var $ = function (sel, root) { return (root || doc).querySelector(sel); };
  var $$ = function (sel, root) { return Array.prototype.slice.call((root || doc).querySelectorAll(sel)); };
  var prefersReduced = window.matchMedia && window.matchMedia("(prefers-reduced-motion: reduce)").matches;
  var formatMoney = function (value) {
    return new Intl.NumberFormat("ru-RU").format(Math.round(Number(value) || 0)) + " ₽";
  };
  var pluralRu = function (n, forms) {
    var num = Math.abs(parseInt(n, 10) || 0);
    var mod10 = num % 10;
    var mod100 = num % 100;
    if (mod100 > 10 && mod100 < 20) { return forms[2]; }
    if (mod10 > 1 && mod10 < 5) { return forms[1]; }
    if (mod10 === 1) { return forms[0]; }
    return forms[2];
  };

  /* ---- Перетаскиваемые карточки категорий в hero --------------------------- */

  var dragZone = $("[data-drag-zone]");

  if (dragZone) {
    var dragChips = $$(".hero-chip", dragZone);
    var linksSvg = dragZone.querySelector("[data-hero-links]");
    var linkPaths = linksSvg ? $$(".hero-visual__link", linksSvg) : [];

    var updateHeroLinks = function () {
      if (!linksSvg || !linkPaths.length) { return; }
      var zoneRect = dragZone.getBoundingClientRect();
      var width = dragZone.clientWidth;
      var height = dragZone.clientHeight;
      if (width <= 0 || height <= 0) { return; }
      linksSvg.setAttribute("viewBox", "0 0 " + width + " " + height);
      var startX = width / 2;
      var startY = height / 2;

      dragChips.forEach(function (chip, index) {
        var path = linkPaths[index];
        if (!path) { return; }
        var rect = chip.getBoundingClientRect();
        var endX = rect.left - zoneRect.left + rect.width / 2;
        var endY = rect.top - zoneRect.top + rect.height / 2;
        var dx = endX - startX;
        var dy = endY - startY;
        var length = Math.sqrt(dx * dx + dy * dy) || 1;
        // Изгибаем линию дугой: контрольная точка смещается перпендикулярно
        // хорде «ядро — карточка», поэтому линия остаётся изогнутой при любом
        // положении карточки.
        var normalX = -dy / length;
        var normalY = dx / length;
        var bow = Math.min(92, Math.max(30, length * 0.24));
        var direction = index % 2 === 0 ? 1 : -1;
        var controlX = (startX + endX) / 2 + normalX * bow * direction;
        var controlY = (startY + endY) / 2 + normalY * bow * direction;
        path.setAttribute(
          "d",
          "M " + startX.toFixed(1) + " " + startY.toFixed(1)
            + " Q " + controlX.toFixed(1) + " " + controlY.toFixed(1)
            + ", " + endX.toFixed(1) + " " + endY.toFixed(1)
        );
      });
    };

    var clampChipToZone = function (chip) {
      if (chip.dataset.dragged !== "1") { return; }
      var maxLeft = Math.max(0, dragZone.clientWidth - chip.offsetWidth);
      var maxTop = Math.max(0, dragZone.clientHeight - chip.offsetHeight);
      var left = parseFloat(chip.style.left || "0");
      var top = parseFloat(chip.style.top || "0");
      chip.style.left = Math.max(0, Math.min(maxLeft, left)) + "px";
      chip.style.top = Math.max(0, Math.min(maxTop, top)) + "px";
    };

    dragChips.forEach(function (chip) {
      chip.addEventListener("pointerdown", function (event) {
        if (event.button !== undefined && event.button !== 0) { return; }
        event.preventDefault();
        var zoneRect = dragZone.getBoundingClientRect();
        var chipRect = chip.getBoundingClientRect();
        var startX = event.clientX;
        var startY = event.clientY;
        var startLeft = chipRect.left - zoneRect.left;
        var startTop = chipRect.top - zoneRect.top;

        chip.dataset.dragged = "1";
        chip.classList.add("is-dragging");
        chip.style.right = "auto";
        chip.style.bottom = "auto";
        chip.style.left = startLeft + "px";
        chip.style.top = startTop + "px";
        chip.style.animation = "none";

        var onMove = function (moveEvent) {
          var maxLeft = Math.max(0, dragZone.clientWidth - chip.offsetWidth);
          var maxTop = Math.max(0, dragZone.clientHeight - chip.offsetHeight);
          var left = startLeft + (moveEvent.clientX - startX);
          var top = startTop + (moveEvent.clientY - startY);
          chip.style.left = Math.max(0, Math.min(maxLeft, left)) + "px";
          chip.style.top = Math.max(0, Math.min(maxTop, top)) + "px";
          updateHeroLinks();
        };
        var onUp = function () {
          chip.classList.remove("is-dragging");
          document.removeEventListener("pointermove", onMove);
          document.removeEventListener("pointerup", onUp);
          document.removeEventListener("pointercancel", onUp);
          updateHeroLinks();
        };
        document.addEventListener("pointermove", onMove);
        document.addEventListener("pointerup", onUp);
        document.addEventListener("pointercancel", onUp);
      });

      chip.addEventListener("dragstart", function (event) { event.preventDefault(); });
    });

    if (linksSvg) {
      updateHeroLinks();
      window.addEventListener("resize", updateHeroLinks);
      if (!prefersReduced) {
        var linksTick = function () {
          if (!doc.hidden) { updateHeroLinks(); }
          window.requestAnimationFrame(linksTick);
        };
        window.requestAnimationFrame(linksTick);
      }
    }

    window.addEventListener("resize", function () {
      dragChips.forEach(clampChipToZone);
    });
  }

  /* ---- Бегущая строка чётко следует за курсором ---------------------------- */

  var ticker = $(".hero-ticker");

  if (ticker) {
    var tickerTrack = ticker.querySelector(".hero-ticker__track");
    var tickerGroup = ticker.querySelector(".hero-ticker__group");
    var tickerFollowActive = false;
    var tickerFollowBase = 0;
    var tickerFollowStartX = 0;
    var tickerLoopWidth = 0;

    var readTickerOffset = function () {
      if (!tickerTrack) { return 0; }
      var transform = window.getComputedStyle(tickerTrack).transform || "none";
      if (transform === "none") { return 0; }
      var match = transform.match(/matrix\(([^)]+)\)/);
      if (!match) { return 0; }
      var parts = match[1].split(",");
      return parseFloat(parts[4]) || 0;
    };

    var startTickerFollow = function (event) {
      if (!tickerTrack || !tickerGroup || event.pointerType === "touch") { return; }
      tickerLoopWidth = tickerGroup.offsetWidth;
      if (tickerLoopWidth <= 0) { return; }
      var current = readTickerOffset() % tickerLoopWidth;
      if (current > 0) { current -= tickerLoopWidth; }
      tickerFollowBase = current;
      tickerFollowStartX = event.clientX;
      tickerFollowActive = true;
      ticker.classList.add("is-following");
      tickerTrack.style.transform = "translateX(" + tickerFollowBase + "px)";
    };

    var moveTickerFollow = function (event) {
      if (!tickerTrack || event.pointerType === "touch") { return; }
      if (!tickerFollowActive) {
        startTickerFollow(event);
        if (!tickerFollowActive) { return; }
      }
      if (tickerLoopWidth <= 0) { return; }
      var target = tickerFollowBase + (event.clientX - tickerFollowStartX);
      var wrapped = target % tickerLoopWidth;
      if (wrapped > 0) { wrapped -= tickerLoopWidth; }
      tickerTrack.style.transform = "translateX(" + wrapped.toFixed(2) + "px)";
    };

    var stopTickerFollow = function () {
      if (!tickerTrack) { return; }
      tickerFollowActive = false;
      ticker.classList.remove("is-following");
      tickerTrack.style.transform = "";
    };

    ticker.addEventListener("pointerenter", startTickerFollow);
    ticker.addEventListener("pointermove", moveTickerFollow);
    ticker.addEventListener("pointerleave", stopTickerFollow);
    ticker.addEventListener("pointercancel", stopTickerFollow);
  }

  /* ---- Появление блоков при скролле --------------------------------------- */

  var revealItems = $$("[data-reveal]");

  if (revealItems.length) {
    if (prefersReduced || !("IntersectionObserver" in window)) {
      revealItems.forEach(function (el) { el.classList.add("is-revealed"); });
    } else {
      var revealObserver = new IntersectionObserver(
        function (entries, observer) {
          entries.forEach(function (entry) {
            if (entry.isIntersecting || entry.boundingClientRect.top < 0) {
              entry.target.classList.add("is-revealed");
              observer.unobserve(entry.target);
            }
          });
        },
        { threshold: 0.1, rootMargin: "0px 0px -6% 0px" }
      );
      revealItems.forEach(function (el) { revealObserver.observe(el); });
    }
  }

  /* ---- Анимированные счётчики --------------------------------------------- */

  var counters = $$("[data-count]");

  if (counters.length) {
    var animateCounter = function (el) {
      if (el.dataset.counted) { return; }
      el.dataset.counted = "1";
      var target = parseInt(el.dataset.count || "0", 10) || 0;
      if (prefersReduced) {
        el.textContent = String(target);
        return;
      }
      var started = null;
      var duration = 1100;
      var step = function (now) {
        if (started === null) { started = now; }
        var progress = Math.min(1, (now - started) / duration);
        var eased = 1 - Math.pow(1 - progress, 3);
        el.textContent = String(Math.round(target * eased));
        if (progress < 1) {
          window.requestAnimationFrame(step);
        } else {
          el.textContent = String(target);
        }
      };
      window.requestAnimationFrame(step);
    };

    if (prefersReduced) {
      counters.forEach(animateCounter);
    } else {
      counters.forEach(function (el) { el.textContent = "0"; });
      // Счётчики запускаем сразу после загрузки — к моменту прокрутки они уже готовы.
      window.setTimeout(function () {
        counters.forEach(animateCounter);
      }, 220);
    }
  }

  /* ---- Мобильное меню публичной шапки ------------------------------------ */

  var menuToggle = $("[data-menu-toggle]");
  var pubHeader = $("[data-pub-header]");

  if (menuToggle && pubHeader) {
    menuToggle.addEventListener("click", function () {
      var opened = pubHeader.classList.toggle("is-open");
      menuToggle.setAttribute("aria-expanded", opened ? "true" : "false");
      menuToggle.setAttribute("aria-label", opened ? "Закрыть меню" : "Открыть меню");
    });
    $$(".pub-nav a", pubHeader).forEach(function (link) {
      link.addEventListener("click", function () {
        pubHeader.classList.remove("is-open");
        menuToggle.setAttribute("aria-expanded", "false");
      });
    });
  }

  /* ---- Сайдбар кабинета на мобильных -------------------------------------- */

  var sidebarToggle = $("[data-sidebar-toggle]");

  if (sidebarToggle) {
    sidebarToggle.addEventListener("click", function () {
      var opened = doc.body.classList.toggle("sidebar-open");
      sidebarToggle.setAttribute("aria-expanded", opened ? "true" : "false");
    });
  }

  /* ---- Демо-доступ на странице входа -------------------------------------- */

  var demoButtons = $$(".demo-account");
  var loginForm = $('form[action="/login"]');

  if (demoButtons.length && loginForm) {
    var emailInput = loginForm.querySelector('input[name="email"]');
    var passwordInput = loginForm.querySelector('input[name="password"]');

    demoButtons.forEach(function (button) {
      button.addEventListener("click", function () {
        if (!emailInput || !passwordInput) {
          return;
        }
        emailInput.value = button.dataset.demoEmail || "";
        passwordInput.value = button.dataset.demoPassword || "";
        demoButtons.forEach(function (other) { other.classList.toggle("is-used", other === button); });
        emailInput.dispatchEvent(new Event("input", { bubbles: true }));
        passwordInput.dispatchEvent(new Event("input", { bubbles: true }));
        var submitBtn = loginForm.querySelector('button[type="submit"]');
        if (submitBtn) {
          submitBtn.focus();
        }
      });
    });
  }

  /* ---- Автоотправка фильтров и селектов ----------------------------------- */

  $$("form[data-autosubmit]").forEach(function (form) {
    $$("select, input[type='checkbox'], input[type='radio']", form).forEach(function (control) {
      control.addEventListener("change", function () {
        if (typeof form.requestSubmit === "function") {
          form.requestSubmit();
        } else {
          form.submit();
        }
      });
    });
  });

  /* ---- Подтверждение опасных действий ------------------------------------- */

  $$("form[data-confirm]").forEach(function (form) {
    form.addEventListener("submit", function (event) {
      if (!window.confirm(form.dataset.confirm || "Вы уверены?")) {
        event.preventDefault();
      }
    });
  });

  /* ---- Поля формы пользователя по роли ------------------------------------ */

  var userForm = $("[data-user-form]");

  if (userForm) {
    var roleSelect = userForm.querySelector("[data-role-select]");
    var roleFields = $$("[data-role-field]", userForm);

    var syncRoleFields = function () {
      if (!roleSelect) {
        return;
      }
      var role = roleSelect.value;
      roleFields.forEach(function (field) {
        var show = field.dataset.roleField === role;
        field.hidden = !show;
        $$("input, select, textarea", field).forEach(function (input) {
          input.disabled = !show;
        });
      });
    };

    if (roleSelect) {
      roleSelect.addEventListener("change", syncRoleFields);
      syncRoleFields();
    }
  }

  /* ---- Корзина: живой пересчёт сумм --------------------------------------- */

  var cartForm = $("[data-cart-form]");

  if (cartForm) {
    var money = function (value) {
      return new Intl.NumberFormat("ru-RU").format(Math.round(value)) + " ₽";
    };

    var recalcCart = function () {
      var subtotal = 0;
      var units = 0;

      $$("[data-cart-item]", cartForm).forEach(function (row) {
        var price = parseInt(row.dataset.price || "0", 10);
        var qtyInput = row.querySelector("[data-qty]");
        var qty = Math.max(0, parseInt(qtyInput ? qtyInput.value : "0", 10) || 0);
        var sum = price * qty;
        subtotal += sum;
        units += qty;
        var sumEl = row.querySelector("[data-row-sum]");
        if (sumEl) {
          sumEl.textContent = money(sum);
        }
      });

      var subtotalEl = $("[data-cart-subtotal]", cartForm);
      var vatEl = $("[data-cart-vat]", cartForm);
      var unitsEl = $("[data-cart-units]", cartForm);
      if (subtotalEl) {
        subtotalEl.textContent = money(subtotal);
      }
      if (vatEl) {
        vatEl.textContent = money(subtotal * 20 / 120);
      }
      if (unitsEl) {
        unitsEl.textContent = String(units);
      }
    };

    cartForm.addEventListener("input", function (event) {
      if (event.target && event.target.matches("[data-qty]")) {
        recalcCart();
      }
    });
  }

  /* ---- Защита несохранённых форм от автообновления ------------------------ */

  var markDirty = function (event) {
    var form = event.target && event.target.closest ? event.target.closest("form") : null;
    if (!form) {
      return;
    }
    var guarded = form.hasAttribute("data-sync-guard") || form.getAttribute("action") === "/cart/add";
    if (guarded) {
      form.dataset.dirty = "1";
    }
  };

  doc.addEventListener("input", markDirty);
  doc.addEventListener("change", markDirty);
  doc.addEventListener("submit", function (event) {
    if (event.target && event.target.form) {
      delete event.target.form.dataset.dirty;
    }
    if (event.target && event.target.dataset) {
      delete event.target.dataset.dirty;
    }
  });

  /* ---- Корзина: добавление без перезагрузки и всплывающее окно ------------- */

  var cartPop = $("[data-cart-pop]");

  var closeCartPop = function () {
    if (!cartPop || cartPop.hidden) { return; }
    cartPop.classList.remove("is-open");
    window.setTimeout(function () {
      if (!cartPop.classList.contains("is-open")) {
        cartPop.hidden = true;
        cartPop.classList.remove("is-error");
      }
    }, 220);
  };

  var openCartPop = function () {
    if (!cartPop) { return; }
    cartPop.hidden = false;
    window.requestAnimationFrame(function () {
      window.requestAnimationFrame(function () {
        cartPop.classList.add("is-open");
      });
    });
  };

  var showCartPop = function (data) {
    if (!cartPop) { return; }
    var product = data.product || {};
    cartPop.classList.remove("is-error");
    var body = $("[data-cart-pop-body]", cartPop);
    if (body) { body.hidden = false; }
    var title = $("[data-cart-pop-title]", cartPop);
    if (title) { title.textContent = "Товар добавлен в корзину"; }

    var list = $("[data-cart-pop-list]", cartPop);
    if (list) {
      list.innerHTML = "";
      var items = (data.cart_items && data.cart_items.length) ? data.cart_items : [{
        code: product.code, name: product.name, article: product.article, brand: product.brand,
        unit: product.unit, qty: data.line_qty, price: product.price, sum: data.line_sum, art: product.art
      }];
      var justAddedCode = product.code || "";

      items.forEach(function (item) {
        var row = document.createElement("div");
        row.className = "cart-pop__item" + (item.code === justAddedCode ? " is-new" : "");

        var artEl = document.createElement("span");
        artEl.className = "cart-pop__art";
        artEl.innerHTML = item.art || "";

        var info = document.createElement("div");
        info.className = "cart-pop__info";
        var nameEl = document.createElement("strong");
        nameEl.textContent = item.name || "";
        var metaEl = document.createElement("span");
        metaEl.textContent = "Артикул " + (item.article || "") + (item.brand ? " · " + item.brand : "");
        var qtyEl = document.createElement("span");
        qtyEl.textContent = item.qty + " " + (item.unit || "шт") + " × " + formatMoney(item.price);
        info.appendChild(nameEl);
        info.appendChild(metaEl);
        info.appendChild(qtyEl);

        var sumEl = document.createElement("strong");
        sumEl.className = "cart-pop__sum";
        sumEl.textContent = formatMoney(item.sum);

        row.appendChild(artEl);
        row.appendChild(info);
        row.appendChild(sumEl);
        list.appendChild(row);
      });

      var addedRow = list.querySelector(".cart-pop__item.is-new");
      if (addedRow) {
        // Прокручиваем только сам список внутри окна, не трогая страницу.
        var rowRect = addedRow.getBoundingClientRect();
        var listRect = list.getBoundingClientRect();
        if (rowRect.bottom > listRect.bottom) {
          list.scrollTop += rowRect.bottom - listRect.bottom + 4;
        } else if (rowRect.top < listRect.top) {
          list.scrollTop -= listRect.top - rowRect.top + 4;
        }
      }
    }

    var total = $("[data-cart-pop-total]", cartPop);
    if (total) {
      total.textContent = "В корзине: " + data.cart_positions + " " + pluralRu(data.cart_positions, ["позиция", "позиции", "позиций"])
        + " · " + formatMoney(data.cart_subtotal);
    }
    var link = $("[data-cart-pop-link]", cartPop);
    if (link) { link.href = data.cart_url || "/dealer/cart"; }
    openCartPop();
  };

  var showCartError = function (message) {
    if (!cartPop) { return; }
    cartPop.classList.add("is-error");
    var body = $("[data-cart-pop-body]", cartPop);
    if (body) { body.hidden = true; }
    var title = $("[data-cart-pop-title]", cartPop);
    if (title) { title.textContent = message || "Не удалось добавить товар."; }
    openCartPop();
  };

  var updateCartBadges = function (units) {
    var headerLink = $(".header-cart");
    if (headerLink) {
      var count = headerLink.querySelector(".header-cart__count");
      if (units > 0) {
        if (!count) {
          count = document.createElement("span");
          count.className = "header-cart__count";
          headerLink.appendChild(count);
        }
        count.textContent = String(units);
      } else if (count) {
        count.remove();
      }
      headerLink.setAttribute("aria-label", "Корзина: " + units + " " + pluralRu(units, ["позиция", "позиции", "позиций"]));
    }
    $$(".topbar__cart-count").forEach(function (el) { el.textContent = String(units); });
    var sideCount = $('.side-nav__link[href="/dealer/cart"] .side-nav__count');
    if (sideCount) { sideCount.textContent = String(units); }
  };

  if (cartPop) {
    var cartPopClose = $("[data-cart-pop-close]", cartPop);
    if (cartPopClose) {
      cartPopClose.addEventListener("click", closeCartPop);
    }
    document.addEventListener("keydown", function (event) {
      if (event.key === "Escape") { closeCartPop(); }
    });
    document.addEventListener("pointerdown", function (event) {
      if (cartPop.hidden || cartPop.contains(event.target)) { return; }
      if (event.target.closest && event.target.closest('form[action="/cart/add"]')) { return; }
      closeCartPop();
    });

    // Прокрутка страницы (например, по «Ходовым позициям») — окно корзины закрывается.
    window.addEventListener("scroll", function () {
      if (!cartPop.hidden) { closeCartPop(); }
    }, { passive: true });

    // Переход на другую вкладку браузера или сворачивание окна — тоже закрываем.
    document.addEventListener("visibilitychange", function () {
      if (document.hidden) { closeCartPop(); }
    });
    window.addEventListener("blur", function () { closeCartPop(); });
    window.addEventListener("pagehide", function () { closeCartPop(); });
    window.addEventListener("hashchange", function () { closeCartPop(); });
  }

  var addToCartForms = $$('form[action="/cart/add"]');

  if (addToCartForms.length && window.fetch && window.FormData) {
    addToCartForms.forEach(function (form) {
      form.addEventListener("submit", function (event) {
        if (form.dataset.nativeSubmit === "1") { return; }
        event.preventDefault();
        if (form.dataset.sending === "1") { return; }
        form.dataset.sending = "1";

        var submitBtn = form.querySelector('button[type="submit"]');
        if (submitBtn) { submitBtn.classList.add("is-loading"); }

        var formData = new FormData(form);
        formData.append("ajax", "1");

        fetch(form.action, {
          method: "POST",
          body: formData,
          credentials: "same-origin",
          headers: { "X-Requested-With": "XMLHttpRequest", "Accept": "application/json" }
        })
          .then(function (response) {
            var type = response.headers.get("content-type") || "";
            if (type.indexOf("application/json") === -1) {
              throw new Error("__not_json__");
            }
            return response.json();
          })
          .then(function (data) {
            delete form.dataset.sending;
            if (submitBtn) { submitBtn.classList.remove("is-loading"); }
            if (!data || !data.ok) {
              showCartError((data && data.error) || "Не удалось добавить товар.");
              return;
            }
            if (submitBtn) {
              submitBtn.classList.add("is-added");
              window.setTimeout(function () { submitBtn.classList.remove("is-added"); }, 1400);
            }
            var qtyInput = form.querySelector('input[name="qty"]');
            if (qtyInput && form.classList.contains("pcard__add")) { qtyInput.value = "1"; }
            updateCartBadges(data.cart_units);
            showCartPop(data);
            delete form.dataset.dirty;
          })
          .catch(function () {
            // Если сервер ответил не JSON (например, сессия истекла) — обычная отправка формы.
            form.dataset.nativeSubmit = "1";
            delete form.dataset.sending;
            if (submitBtn) { submitBtn.classList.remove("is-loading"); }
            form.submit();
          });
      });
    });
  }

  /* ---- Приглашение войти перед покупкой ------------------------------------ */

  var authPrompt = $("[data-auth-prompt]");
  var lastAuthTrigger = null;

  var openAuthPrompt = function (trigger) {
    if (!authPrompt) { return; }
    lastAuthTrigger = trigger || null;
    authPrompt.hidden = false;
    document.documentElement.classList.add("modal-open");
    window.requestAnimationFrame(function () {
      window.requestAnimationFrame(function () {
        authPrompt.classList.add("is-open");
      });
    });
    var focusTarget = authPrompt.querySelector(".auth-prompt__actions .btn");
    if (focusTarget) {
      try { focusTarget.focus({ preventScroll: true }); } catch (e) { focusTarget.focus(); }
    }
  };

  var closeAuthPrompt = function () {
    if (!authPrompt || authPrompt.hidden) { return; }
    authPrompt.classList.remove("is-open");
    document.documentElement.classList.remove("modal-open");
    window.setTimeout(function () {
      if (!authPrompt.classList.contains("is-open")) {
        authPrompt.hidden = true;
      }
    }, 220);
    if (lastAuthTrigger && lastAuthTrigger.focus) {
      try { lastAuthTrigger.focus({ preventScroll: true }); } catch (e) { /* ignore */ }
    }
  };

  if (authPrompt) {
    document.addEventListener("click", function (event) {
      if (!event.target.closest) { return; }
      var opener = event.target.closest("[data-auth-prompt-open]");
      if (opener) {
        event.preventDefault();
        openAuthPrompt(opener);
        return;
      }
      if (event.target.closest("[data-auth-prompt-close]")) {
        event.preventDefault();
        closeAuthPrompt();
      }
    });

    document.addEventListener("keydown", function (event) {
      if (authPrompt.hidden) { return; }
      if (event.key === "Escape") {
        closeAuthPrompt();
        return;
      }
      if (event.key === "Tab") {
        var focusable = $$("a[href], button:not([disabled]), input, select, textarea", authPrompt).filter(function (el) {
          return el.offsetParent !== null;
        });
        if (!focusable.length) { return; }
        var first = focusable[0];
        var last = focusable[focusable.length - 1];
        if (event.shiftKey && document.activeElement === first) {
          event.preventDefault();
          last.focus();
        } else if (!event.shiftKey && document.activeElement === last) {
          event.preventDefault();
          first.focus();
        }
      }
    });
  }

  /* ---- Кнопка «Наверх» на публичных страницах ------------------------------ */

  var toTopButton = $("[data-to-top]");

  if (toTopButton) {
    var updateToTop = function () {
      toTopButton.classList.toggle("is-visible", window.scrollY > 360);
    };
    window.addEventListener("scroll", updateToTop, { passive: true });
    updateToTop();
    toTopButton.addEventListener("click", function () {
      if (prefersReduced) {
        window.scrollTo(0, 0);
      } else {
        window.scrollTo({ top: 0, behavior: "smooth" });
      }
    });
  }

  /* ---- Живая синхронизация с 1С ------------------------------------------- */

  var watch = $("[data-sync-watch]");

  if (watch) {
    var currentRevision = watch.dataset.syncRevision || "";
    var latestRevision = currentRevision;
    var autoReload = watch.dataset.syncAuto === "1" && !$("[data-no-auto-reload]");
    var toast = $("[data-sync-toast]");
    var toastText = $("[data-sync-toast-text]");
    var reloadBtn = $("[data-sync-reload]");
    var toastTimer = null;
    var polling = false;

    var showToast = function (message, withButton) {
      if (!toast || !toastText) {
        return;
      }
      if (toastTimer) {
        window.clearTimeout(toastTimer);
      }
      toastText.textContent = message;
      toast.hidden = false;
      if (reloadBtn) {
        reloadBtn.hidden = !withButton;
      }
      if (!withButton) {
        toastTimer = window.setTimeout(function () { toast.hidden = true; }, 5000);
      }
    };

    if (reloadBtn) {
      reloadBtn.addEventListener("click", function () {
        window.location.reload();
      });
    }

    // После автообновления показываем короткое уведомление.
    try {
      var storedToast = window.sessionStorage.getItem("volt_sync_toast");
      if (storedToast) {
        window.sessionStorage.removeItem("volt_sync_toast");
        showToast(storedToast, false);
      }
    } catch (e) { /* sessionStorage недоступен — не страшно */ }

    var applyState = function (data) {
      var online = data.ok !== false && data.online !== false;

      $$("[data-sync-pill]").forEach(function (pill) {
        pill.classList.toggle("is-offline", !online);
        var text = pill.querySelector(".sync-pill__text");
        if (text) {
          text.textContent = online ? "1С на связи" : "1С недоступна";
        }
        pill.title = online ? "Данные на сайте синхронизируются с 1С автоматически" : "Нет связи с 1С. Показаны последние загруженные данные.";
      });

      if (data.last_sync_time) {
        $$(".js-sync-time").forEach(function (el) { el.textContent = data.last_sync_time; });
      }
      if (data.revision !== undefined) {
        $$(".js-sync-rev").forEach(function (el) { el.textContent = String(data.revision); });
      }
      if (data.stats && data.stats.active_orders !== undefined) {
        $$(".js-sync-active-orders").forEach(function (el) { el.textContent = String(data.stats.active_orders); });
      }
      $$(".js-sync-pill-inline").forEach(function (el) {
        el.textContent = online ? "1С на связи" : "1С недоступна";
      });
    };

    var hasDirtyForm = function () {
      return !!doc.querySelector('form[data-dirty="1"]');
    };

    var isEditing = function () {
      var el = doc.activeElement;
      return !!el && /^(INPUT|TEXTAREA|SELECT)$/.test(el.tagName);
    };

    var poll = function () {
      if (polling) {
        return;
      }
      polling = true;
      var url = "/api/sync?v=" + encodeURIComponent(latestRevision);

      fetch(url, { headers: { Accept: "application/json" }, cache: "no-store" })
        .then(function (response) { return response.json(); })
        .then(function (data) {
          polling = false;
          applyState(data);

          if (data.revision === undefined || data.revision === null) {
            return;
          }

          var serverRev = String(data.revision);
          if (serverRev === latestRevision) {
            return;
          }

          // На сервере появилась новая версия данных из 1С.
          latestRevision = serverRev;

          if (serverRev !== currentRevision) {
            if (autoReload && !hasDirtyForm() && !isEditing()) {
              try {
                window.sessionStorage.setItem(
                  "volt_sync_toast",
                  "Цены и наличие обновлены" + (data.last_sync_time ? " · " + data.last_sync_time : "")
                );
              } catch (e) { /* ignore */ }
              window.location.reload();
              return;
            }
            showToast("Цены и наличие обновились. Нажмите «Обновить», чтобы увидеть изменения.", true);
          }
        })
        .catch(function () {
          polling = false;
          applyState({ ok: false, online: false });
        });
    };

    window.setInterval(poll, 3000);
    window.setTimeout(poll, 1200);

    // При возврате на вкладку проверяем изменения сразу, не дожидаясь таймера.
    doc.addEventListener("visibilitychange", function () {
      if (!doc.hidden) {
        poll();
      }
    });
  }
})();
