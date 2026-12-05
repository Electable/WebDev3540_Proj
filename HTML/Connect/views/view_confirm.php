<?php // CONNECT / view_confirm.php : the "Are you sure?" pop-up. Included at the bottom of every Organiser and Admin page.
// Any form written as  <form data-confirm="Cancel this event?">  asks first, and so does a single button written as
// <button data-confirm="...">. Cancel (or Esc, or a click outside) stops it.
?>
  <script>
    document.querySelectorAll("form").forEach(function (form) {
      form.addEventListener("submit", function (e) {
        var button = e.submitter;       // the button that was clicked
        var text = (button && button.getAttribute("data-confirm")) || form.getAttribute("data-confirm");
        if (!text) { return; }          // nothing to ask, send the form
        e.preventDefault();

        var overlay = document.createElement("div");
        overlay.className = "overlay";
        overlay.innerHTML =
          '<div class="modal">' +
            '<div class="modal-head"><h2>Are you sure?</h2><button type="button" class="modal-close" data-no>&times;</button></div>' +
            '<div class="modal-body"><p id="confirm-text"></p></div>' +
            '<div class="modal-foot"><button type="button" class="btn" data-no>Cancel</button>' +
            '<button type="button" class="btn primary" data-yes>Yes, continue</button></div>' +
          '</div>';
        document.body.appendChild(overlay);
        overlay.querySelector("#confirm-text").textContent = text;

        function close() { overlay.remove(); document.removeEventListener("keydown", onKey); }
        function onKey(ev) { if (ev.key === "Escape") { close(); } }
        document.addEventListener("keydown", onKey);

        overlay.onclick = function (ev) { if (ev.target === overlay) { close(); } };
        overlay.querySelectorAll("[data-no]").forEach(function (b) { b.onclick = close; });
        overlay.querySelector("[data-yes]").onclick = function () {
          close();
          if (button && button.name) {   // form.submit() forgets the clicked button, so send its value ourselves
            var hidden = document.createElement("input");
            hidden.type = "hidden"; hidden.name = button.name; hidden.value = button.value;
            form.appendChild(hidden);
          }
          form.submit();
        };
      });
    });
  </script>
