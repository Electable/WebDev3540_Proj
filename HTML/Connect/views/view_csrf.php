<?php /* ADDED by Moses: puts the anti-forgery token into every POST form on the page (also forms that are submitted by script). Checked in Connect/auth_check.php. */ ?>
<script>
  (function () {
    var token = <?php echo json_encode(eh_csrf()); ?>;
    function addToken() {
      var forms = document.querySelectorAll("form");
      for (var i = 0; i < forms.length; i++) {
        if ((forms[i].method || "").toLowerCase() !== "post" || forms[i].querySelector("input[name=eh_csrf]")) { continue; }
        var field = document.createElement("input");
        field.type = "hidden"; field.name = "eh_csrf"; field.value = token;
        forms[i].appendChild(field);
      }
    }
    addToken();
    document.addEventListener("submit", addToken, true);   // safety net for forms that appear later
  })();
</script>
