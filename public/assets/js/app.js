document.getElementById("menuToggle")?.addEventListener("click", () => {
  document.getElementById("sidebar").classList.toggle("open");
});

document.querySelectorAll("form[data-confirm]").forEach((form) => {
  form.addEventListener("submit", (event) => {
    if (!window.confirm(form.dataset.confirm)) event.preventDefault();
  });
});

document.querySelectorAll("[data-autohide]").forEach((toast) => {
  setTimeout(() => toast.classList.remove("show"), 4000);
});

document.querySelectorAll("[data-print]").forEach((button) => {
  button.addEventListener("click", () => window.print());
});

document.querySelectorAll("[data-role-select]").forEach((select) => {
  const toggle = () => {
    document.querySelectorAll("[data-for-role]").forEach((field) => {
      field.hidden = field.dataset.forRole !== select.value;
    });
  };
  select.addEventListener("change", toggle);
  toggle();
});

document.querySelectorAll("[data-manager-select]").forEach((select) => {
  const toggle = () => {
    document.querySelectorAll("[data-manager]").forEach((option) => {
      const offered = option.dataset.manager === select.value;
      option.hidden = !offered;
      option.querySelector("input").disabled = !offered;
    });
  };
  select.addEventListener("change", toggle);
  toggle();
});

document.querySelectorAll("[data-dropdown]").forEach((dropdown) => {
  document.addEventListener("click", (event) => {
    if (!dropdown.contains(event.target)) dropdown.open = false;
  });
  document.addEventListener("keydown", (event) => {
    if (event.key === "Escape") dropdown.open = false;
  });
});
