const demoDevices = [
  {
    code: "DEV-001",
    name: "حاسوب مكتبي Dell",
    category: "حاسوب",
    lab: "مخبر البرمجيات",
    status: "يعمل",
    date: "12/03/2024",
  },
  {
    code: "DEV-002",
    name: "مبدل شبكي Cisco",
    category: "شبكات",
    lab: "مخبر الشبكات",
    status: "يعمل",
    date: "05/06/2024",
  },
  {
    code: "DEV-003",
    name: "جهاز عرض Epson",
    category: "عرض",
    lab: "مخبر البرمجيات",
    status: "يحتاج صيانة",
    date: "18/09/2022",
  },
  {
    code: "DEV-004",
    name: "مزود طاقة مختبري",
    category: "قياس",
    lab: "مخبر الإلكترونيات",
    status: "خارج الخدمة",
    date: "21/01/2021",
  },
  {
    code: "DEV-005",
    name: "طابعة HP LaserJet",
    category: "طباعة",
    lab: "مخبر الشبكات",
    status: "يعمل",
    date: "10/11/2023",
  },
];
let devices = [...demoDevices];
const pageNames = {
  overview: "الرئيسية",
  devices: "إدارة الأجهزة",
  faults: "الأعطال",
  maintenance: "الصيانة",
  calibration: "المعايرة",
  schedule: "الصيانة الدورية",
  lifecycle: "العمر الافتراضي",
  reports: "التقارير",
  users: "المستخدمون",
  settings: "الإعدادات",
};
const $ = (s, root = document) => root.querySelector(s);
const $$ = (s, root = document) => [...root.querySelectorAll(s)];
function showPage(name) {
  if (!pageNames[name]) return;
  $$(".page-section").forEach((p) =>
    p.classList.toggle("active", p.id === `page-${name}`),
  );
  $$(".nav-link").forEach((b) =>
    b.classList.toggle("active", b.dataset.page === name),
  );
  $("#currentSection").textContent = pageNames[name];
  $("#sidebar").classList.remove("open");
  window.location.hash = name;
}
$$(".nav-link").forEach((btn) =>
  btn.addEventListener("click", () => showPage(btn.dataset.page)),
);
$$("[data-go]").forEach((btn) =>
  btn.addEventListener("click", () => showPage(btn.dataset.go)),
);
$("#menuToggle").addEventListener("click", () =>
  $("#sidebar").classList.toggle("open"),
);
$("#todayDate").textContent = new Intl.DateTimeFormat("ar-SY", {
  weekday: "long",
  year: "numeric",
  month: "long",
  day: "numeric",
}).format(new Date());
function statusBadge(status) {
  const cls =
    status === "يعمل"
      ? "success"
      : status === "يحتاج صيانة"
        ? "warning"
        : "danger";
  return `<span class="badge ${cls}">${status}</span>`;
}
function renderDevices() {
  const q = ($("#deviceSearch")?.value || "").trim().toLowerCase();
  const status = $("#deviceStatusFilter")?.value || "";
  const lab = $("#labFilter")?.value || "";
  const filtered = devices.filter(
    (d) =>
      `${d.name} ${d.code}`.toLowerCase().includes(q) &&
      (!status || d.status === status) &&
      (!lab || d.lab === lab),
  );
  $("#devicesTable").innerHTML =
    filtered
      .map(
        (d) =>
          `<tr><td>${escapeHtml(d.code)}</td><td><b>${escapeHtml(d.name)}</b></td><td>${escapeHtml(d.category)}</td><td>${escapeHtml(d.lab)}</td><td>${statusBadge(d.status)}</td><td>${escapeHtml(d.date || "—")}</td><td><button class="text-btn" data-view="${escapeHtml(d.code)}">عرض</button></td></tr>`,
      )
      .join("") ||
    '<tr><td colspan="7" style="text-align:center;padding:25px">لا توجد نتائج مطابقة</td></tr>';
  $("#deviceCount").textContent =
    `عرض ${filtered.length} من ${devices.length} أجهزة`;
  $("#recentDevices").innerHTML = devices
    .slice(-4)
    .reverse()
    .map(
      (d) =>
        `<tr><td>${escapeHtml(d.code)}</td><td>${escapeHtml(d.name)}</td><td>${escapeHtml(d.lab)}</td><td>${statusBadge(d.status)}</td><td>${escapeHtml(d.date || "—")}</td></tr>`,
    )
    .join("");
  $("#statDevices").textContent =
    128 + Math.max(0, devices.length - demoDevices.length);
}
function escapeHtml(value) {
  return String(value ?? "").replace(
    /[&<>"']/g,
    (c) =>
      ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" })[
        c
      ],
  );
}
["#deviceSearch", "#deviceStatusFilter", "#labFilter"].forEach((sel) =>
  $(sel).addEventListener("input", renderDevices),
);
function openModal(id) {
  const el = $("#" + id);
  if (el) el.classList.add("show");
}
function closeModal(el) {
  el.closest(".modal-backdrop")?.classList.remove("show");
}
$("#addDeviceBtn").addEventListener("click", () => openModal("deviceModal"));
$$("[data-modal]").forEach((btn) =>
  btn.addEventListener("click", () => openModal(btn.dataset.modal)),
);
$$("[data-close]").forEach((btn) =>
  btn.addEventListener("click", () => closeModal(btn)),
);
$$(".modal-backdrop").forEach((backdrop) =>
  backdrop.addEventListener("click", (e) => {
    if (e.target === backdrop) backdrop.classList.remove("show");
  }),
);
document.addEventListener("keydown", (e) => {
  if (e.key === "Escape")
    $$(".modal-backdrop.show").forEach((m) => m.classList.remove("show"));
});
$("#deviceForm").addEventListener("submit", (e) => {
  e.preventDefault();
  const data = Object.fromEntries(new FormData(e.currentTarget).entries());
  const date = data.purchaseDate
    ? new Date(data.purchaseDate + "T00:00:00").toLocaleDateString("en-GB")
    : "—";
  devices.unshift({
    code: data.code,
    name: data.name,
    category: data.category,
    lab: data.lab,
    status: data.status,
    date,
  });
  renderDevices();
  e.currentTarget.reset();
  $("#deviceModal").classList.remove("show");
  showPage("devices");
  notify("تمت إضافة الجهاز إلى القائمة التجريبية.");
});
$$(".generic-form").forEach((form) =>
  form.addEventListener("submit", (e) => {
    e.preventDefault();
    form.closest(".modal-backdrop").classList.remove("show");
    form.reset();
    notify(
      "تم تسجيل البيانات في النموذج التجريبي. اربط هذا النموذج بواجهة Laravel لحفظها فعلياً.",
    );
  }),
);
function notify(message) {
  const toast = $("#toast");
  toast.textContent = message;
  toast.classList.add("show");
  clearTimeout(notify.timer);
  notify.timer = setTimeout(() => toast.classList.remove("show"), 3000);
}
$("#notificationBtn").addEventListener("click", () =>
  notify("لديك 3 تنبيهات تتعلق بمواعيد الصيانة والمعايرة."),
);
$("#printReport").addEventListener("click", () => window.print());
$("#saveSettings").addEventListener("click", () =>
  notify("واجهة الإعدادات جاهزة للربط مع الخادم."),
);
document.addEventListener("click", (e) => {
  const btn = e.target.closest("[data-view]");
  if (btn) {
    const d = devices.find((x) => x.code === btn.dataset.view);
    if (d) notify(`${d.name} — ${d.lab} — ${d.status}`);
  }
});
const initial = location.hash.replace("#", "");
showPage(pageNames[initial] ? initial : "overview");
renderDevices();
