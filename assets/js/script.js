const $ = (s, el = document) => el.querySelector(s);
const $$ = (s, el = document) => [...el.querySelectorAll(s)];

const menu = $("#navMenu");
const menuBtn = $("#menuBtn");
if (menu && menuBtn) {
  menuBtn.onclick = () => menu.classList.toggle("buka");
  $$("#navMenu a").forEach(a => a.onclick = () => menu.classList.remove("buka"));
}

const shareButton = $("[data-share-dashboard]");
if (shareButton) {
  shareButton.addEventListener("click", async () => {
    const shareData = { title: document.title, text: "Bersama Peduli Lindungi, mari bantu sesama.", url: location.href };
    const status = $(".share-status", shareButton.parentElement);
    try {
      if (navigator.share) {
        await navigator.share(shareData);
        status.textContent = "Terima kasih sudah menyebarkan kebaikan.";
      } else {
        await navigator.clipboard.writeText(shareData.url);
        status.textContent = "Tautan halaman berhasil disalin.";
      }
    } catch (error) {
      if (error.name !== "AbortError") status.textContent = "Halaman belum dapat dibagikan dari browser ini.";
    }
  });
}

const photoViewer = $("#photoViewer");
const photoViewerImage = $("#photoViewerImage");
const photoViewerCaption = $("#photoViewerCaption");
if (photoViewer && photoViewerImage && photoViewerCaption) {
  $$(".hero-inner > img, .about > img, .card img, .gallery img").forEach((image, index) => {
    const label = image.alt || `Foto ${index + 1}`;
    image.classList.add("zoomable-photo");
    image.tabIndex = 0;
    image.setAttribute("role", "button");
    image.setAttribute("aria-label", `Perbesar foto: ${label}`);

    const openViewer = () => {
      photoViewerImage.src = image.currentSrc || image.src;
      photoViewerImage.alt = label;
      photoViewerCaption.textContent = label;
      photoViewer.showModal();
    };

    image.addEventListener("click", openViewer);
    image.addEventListener("keydown", event => {
      if (event.key === "Enter" || event.key === " ") {
        event.preventDefault();
        openViewer();
      }
    });
  });

  $("[data-close-photo]")?.addEventListener("click", () => photoViewer.close());
    photoViewer.addEventListener("cancel", event => {
      event.preventDefault();
      photoViewer.close();
    });
    document.addEventListener("keydown", event => {
      if (event.key === "Escape" && photoViewer.open) photoViewer.close();
    });
  photoViewer.addEventListener("click", event => {
    if (event.target === photoViewer) photoViewer.close();
  });
}

$$("a[data-program]").forEach(a =>
  a.onclick = () => $("#programSelect").value = a.dataset.program);

$$(".card, .about > *, .gallery > *, .form-wrap").forEach(el => el.classList.add("reveal"));
$$(".bar").forEach(b => b.style.width = "0");

function hitung(el) {
  const target = +el.dataset.target;
  const mulai = performance.now();
  const jalan = t => {
    const p = Math.min((t - mulai) / 1500, 1);
    el.textContent = Math.round(target * p).toLocaleString("id-ID");
    if (p < 1) requestAnimationFrame(jalan);
  };
  requestAnimationFrame(jalan);
}

const tampil = new IntersectionObserver(items => {
  items.forEach(i => {
    if (!i.isIntersecting) return;
    const el = i.target;
    el.classList.add("show");
    if (el.matches(".count")) hitung(el);
    if (el.matches(".bar")) el.style.width = el.dataset.percent + "%";
    tampil.unobserve(el);
  });
});

$$(".reveal, .count, .bar").forEach(el => tampil.observe(el));
