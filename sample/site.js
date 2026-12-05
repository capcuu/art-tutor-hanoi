/* Sample page: ScrollCraft mount + slot-sheet signature move */

(function () {
  if (window.ScrollCraft && typeof ScrollCraft.mount === "function") {
    ScrollCraft.mount(document.body);
  }

  var dialog = document.getElementById("book-lite");
  var slotLabel = document.getElementById("book-lite-slot");
  var thanks = document.getElementById("book-lite-thanks");
  var submit = document.getElementById("book-lite-submit");
  if (!dialog || !slotLabel) return;

  function openForSlot(button) {
    var when = button.getAttribute("data-slot") || button.textContent.trim();
    var kind = button.getAttribute("data-kind") || "Adult";
    slotLabel.textContent = when;
    var radios = dialog.querySelectorAll('input[name="kind"]');
    radios.forEach(function (radio) {
      radio.checked = radio.value === kind;
    });
    if (thanks) thanks.hidden = true;
    if (typeof dialog.showModal === "function") {
      dialog.showModal();
    } else {
      dialog.setAttribute("open", "");
    }
    var first = dialog.querySelector('input[name="name"]');
    if (first) first.focus();
  }

  document.querySelectorAll(".slot").forEach(function (button) {
    button.addEventListener("click", function () {
      openForSlot(button);
    });
  });

  if (submit) {
    submit.addEventListener("click", function () {
      if (thanks) thanks.hidden = false;
    });
  }

  dialog.addEventListener("click", function (event) {
    if (event.target === dialog) {
      dialog.close();
    }
  });
})();
