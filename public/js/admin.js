/* Admin dashboard: tabs, demo forms and the inquiry reply composer. */
  // Keep the tabs and panels in sync, including keyboard navigation.
  (function () {
    var tabs = Array.prototype.slice.call(document.querySelectorAll('[data-admin-tab]'));
    var panels = Array.prototype.slice.call(document.querySelectorAll('[data-admin-panel]'));

    function activateTab(tab, moveFocus) {
      tabs.forEach(function (item) {
        var isSelected = item === tab;
        item.setAttribute('aria-selected', String(isSelected));
        item.tabIndex = isSelected ? 0 : -1;
      });

      panels.forEach(function (panel) {
        var isActive = panel.dataset.adminPanel === tab.dataset.adminTab;
        panel.hidden = !isActive;
        panel.classList.toggle('admin-panel--active', isActive);
      });

      if (moveFocus) {
        tab.focus();
      }
    }

    tabs.forEach(function (tab, index) {
      tab.addEventListener('click', function () {
        activateTab(tab, false);
      });

      tab.addEventListener('keydown', function (event) {
        var nextIndex = index;
        if (event.key === 'ArrowDown' || event.key === 'ArrowRight') {
          nextIndex = (index + 1) % tabs.length;
        } else if (event.key === 'ArrowUp' || event.key === 'ArrowLeft') {
          nextIndex = (index - 1 + tabs.length) % tabs.length;
        } else if (event.key === 'Home') {
          nextIndex = 0;
        } else if (event.key === 'End') {
          nextIndex = tabs.length - 1;
        } else {
          return;
        }

        event.preventDefault();
        activateTab(tabs[nextIndex], true);
      });
    });

    // Preview forms show that no data is saved or sent yet.
    document.querySelectorAll('[data-admin-demo-form]').forEach(function (form) {
      form.addEventListener('submit', function (event) {
        event.preventDefault();
        var status = form.querySelector('[data-admin-status]');
        if (status) {
          status.textContent = 'This feature is coming soon. This form does not save or send data yet.';
          status.hidden = false;
        }
      });
    });

    // Open the Inquiries tab after a filter, a page change or a reply.
    var startMarker = document.querySelector('[data-admin-start-tab]');
    if (startMarker) {
      var startTab = tabs.filter(function (t) { return t.dataset.adminTab === startMarker.dataset.adminStartTab; })[0];
      if (startTab) activateTab(startTab, false);
    }

    // Inquiry inbox: clicking a message fills the reply form. The recipient is locked to that customer's email.
    (function () {
      var form = document.querySelector('[data-reply-form]');
      if (!form) return;
      var items = Array.prototype.slice.call(document.querySelectorAll('[data-inquiry]'));
      var fields = form.querySelector('[data-reply-fields]');
      var target = form.querySelector('[data-reply-target]');
      var quote = form.querySelector('[data-reply-quote]');
      var quoteText = form.querySelector('[data-reply-quote-text]');
      var recipient = form.querySelector('#inquiry-email');
      var subject = form.querySelector('#inquiry-subject');
      var body = form.querySelector('#inquiry-reply');
      var idField = form.querySelector('[name="inquiry_id"]');
      var submit = form.querySelector('[type="submit"]');
      var current = null;

      function select(item, keepValues) {
        if (item === current) return;
        if (!keepValues && current && body.value.trim() !== '' &&
            !window.confirm('Discard the reply you started for ' + current.dataset.name + '?')) return;
        current = item;
        items.forEach(function (i) { i.classList.toggle('is-selected', i === item); });
        form.action = item.dataset.replyUrl;
        idField.value = item.dataset.inquiryId;
        recipient.value = item.dataset.email;
        target.textContent = 'Replying to ' + item.dataset.name;
        quoteText.textContent = item.querySelector('.admin-inbox__message').textContent;
        quote.hidden = false;
        fields.disabled = false;
        if (!keepValues) {
          subject.value = item.dataset.replySubject;
          body.value = '';
        }
      }

      items.forEach(function (item) {
        item.querySelector('summary').addEventListener('click', function () { select(item, false); });
      });

      // After a failed send or a validation error, pick the same message again and keep what was typed.
      var restoreId = form.dataset.selectedId;
      if (restoreId) {
        var again = items.filter(function (i) { return i.dataset.inquiryId === restoreId; })[0];
        if (again) { again.open = true; select(again, true); }
      }

      form.addEventListener('submit', function (event) {
        // Nothing picked yet: the form's address is not a reply address, so do not send it anywhere.
        if (!current) { event.preventDefault(); return; }
        submit.disabled = true;
        submit.textContent = 'Sending...';
      });

      // Coming back with the browser's Back button can restore the page with the button stuck on "Sending...".
      window.addEventListener('pageshow', function (event) {
        if (event.persisted) {
          submit.disabled = false;
          submit.textContent = submit.dataset.label || 'Send reply';
        }
      });
    })();
  })();
