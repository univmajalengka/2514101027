const menuToggle = document.querySelector('.menu-toggle');
const mainMenu = document.querySelector('.main-menu');

menuToggle.addEventListener('click', () => {
  const isOpen = menuToggle.getAttribute('aria-expanded') === 'true';
  menuToggle.setAttribute('aria-expanded', String(!isOpen));
  menuToggle.setAttribute('aria-label', isOpen ? 'Buka menu' : 'Tutup menu');
  mainMenu.classList.toggle('open', !isOpen);
});

mainMenu.querySelectorAll('a').forEach((link) => {
  link.addEventListener('click', () => {
    menuToggle.setAttribute('aria-expanded', 'false');
    menuToggle.setAttribute('aria-label', 'Buka menu');
    mainMenu.classList.remove('open');
  });
});

const navLinks = [...document.querySelectorAll('.nav-link')];
const observedSections = navLinks
  .map((link) => document.querySelector(link.getAttribute('href')))
  .filter(Boolean);

const sectionObserver = new IntersectionObserver((entries) => {
  entries.forEach((entry) => {
    if (!entry.isIntersecting) return;
    navLinks.forEach((link) => {
      const isActive = link.getAttribute('href') === `#${entry.target.id}`;
      link.classList.toggle('active', isActive);
      if (isActive) link.setAttribute('aria-current', 'location');
      else link.removeAttribute('aria-current');
    });
  });
}, { rootMargin: '-35% 0px -55% 0px' });

observedSections.forEach((section) => sectionObserver.observe(section));

const lightbox = document.querySelector('.lightbox');
const lightboxImage = lightbox.querySelector('img');

document.querySelectorAll('.gallery-card').forEach((card) => {
  card.addEventListener('click', () => {
    const image = card.querySelector('img');
    lightboxImage.src = card.dataset.full || image.src;
    lightboxImage.alt = image.alt;
    lightbox.showModal();
  });
});

lightbox.querySelector('.lightbox-close').addEventListener('click', () => lightbox.close());
lightbox.addEventListener('click', (event) => {
  if (event.target === lightbox) lightbox.close();
});

const bookingDialog = document.querySelector('#booking-dialog');
const bookingForm = document.querySelector('#booking-form');
const bookingPackage = document.querySelector('#booking-package');
const bookingDate = document.querySelector('#booking-date');
const bookingParticipants = document.querySelector('#booking-participants');
const bookingFormError = document.querySelector('#booking-form-error');

if (bookingDialog && bookingForm) {
  const money = new Intl.NumberFormat('id-ID');
  const priceText = (amount) => `Rp${money.format(amount)}`;

  const updateBookingEstimate = () => {
    const selectedOption = bookingPackage.selectedOptions[0];
    const ticketPrice = Number(selectedOption?.dataset.price || 0);
    const participants = Math.max(0, Number(bookingParticipants.value || 0));
    const total = ticketPrice * participants;
    const packageName = selectedOption?.dataset.name || '';
    const isPhotoSession = selectedOption?.dataset.unit === 'session';
    const schedule = selectedOption?.dataset.schedule || '';
    const [year, month, day] = (bookingDate.value || '').split('-').map(Number);
    const visitDay = year && month && day ? new Date(year, month - 1, day).getDay() : null;
    const visitIsWeekend = visitDay === 0 || visitDay >= 5;
    const scheduleMatches = !schedule || visitDay === null || (schedule === 'weekend' ? visitIsWeekend : !visitIsWeekend);
    const visitTime = packageName.toLowerCase().includes('pagi')
      ? (schedule === 'weekend' ? '08.00–16.00 · Minggu mulai 06.30' : '08.00–16.00')
      : (schedule === 'weekend' ? '16.00–21.00' : '16.00–20.00');

    document.querySelector('#ticket-summary-package').textContent = packageName || 'Pilih paket';
    document.querySelector('#ticket-summary-badge').textContent = isPhotoSession ? 'PAKET FOTO' : 'TIKET MASUK';
    document.querySelector('#ticket-summary-schedule').textContent = isPhotoSession
      ? 'Sesi foto 30 menit'
      : schedule
        ? `${schedule === 'weekday' ? 'Senin–Kamis' : 'Jumat–Minggu'} · ${visitTime}`
        : 'Spot foto dan panorama PICTNIQ Land';
    document.querySelector('#ticket-summary-date').textContent = bookingDate.value
      ? `${String(day).padStart(2, '0')}/${String(month).padStart(2, '0')}/${year}`
      : 'Pilih tanggal';
    document.querySelector('#booking-quantity-label').textContent = isPhotoSession ? 'Jumlah sesi foto' : 'Jumlah pengunjung';
    document.querySelector('#ticket-summary-quantity-label').textContent = isPhotoSession ? 'Sesi foto' : 'Pengunjung';
    document.querySelector('#ticket-summary-count').textContent = isPhotoSession ? `${participants} sesi` : `${participants} orang`;
    document.querySelector('#ticket-summary-price-label').textContent = isPhotoSession ? 'Harga per sesi' : 'Harga per tiket';
    document.querySelector('#ticket-summary-unit-price').textContent = priceText(ticketPrice);
    document.querySelector('#ticket-summary-total').textContent = priceText(total);
    document.querySelector('#ticket-summary-note').textContent = isPhotoSession
      ? 'Harga awal untuk satu sesi foto 30 menit. Detail layanan dapat dicek melalui tautan info paket.'
      : 'Tiket masuk mencakup spot foto utama. Wahana atau spot berbayar tertentu dapat dikenakan biaya terpisah.';
    document.querySelector('#booking-hint').textContent = isPhotoSession
      ? 'Paket foto dihitung per sesi 30 menit.'
      : 'Sesi weekday berlaku Senin–Kamis. Sesi weekend berlaku Jumat–Minggu.';
    if (!bookingForm.querySelector('[name="id"]').value) {
      bookingDialog.querySelector('#booking-title').textContent = isPhotoSession ? 'Pesan sesi foto' : 'Rencanakan kunjunganmu';
    }
    bookingFormError.textContent = scheduleMatches
      ? ''
      : 'Sesi yang dipilih tidak sesuai dengan hari kunjungan.';
    return scheduleMatches;
  };

  const clearBookingForNewOrder = (packageId) => {
    bookingForm.reset();
    bookingForm.querySelector('[name="id"]').value = '';
    bookingForm.querySelector('[name="nama_pemesan"]').value = '';
    bookingForm.querySelector('[name="nomor_hp"]').value = '';
    bookingDate.value = bookingDate.min;
    bookingParticipants.value = '1';
    bookingPackage.value = packageId;
    bookingFormError.textContent = '';
    updateBookingEstimate();
  };

  document.querySelectorAll('[data-book-package]').forEach((button) => {
    button.addEventListener('click', () => {
      clearBookingForNewOrder(button.dataset.bookPackage);
      bookingDialog.showModal();
    });
  });

  bookingDialog.querySelector('.booking-dialog-close').addEventListener('click', () => bookingDialog.close());
  bookingDialog.addEventListener('click', (event) => {
    if (event.target === bookingDialog) bookingDialog.close();
  });

  bookingForm.addEventListener('input', updateBookingEstimate);
  bookingForm.addEventListener('change', updateBookingEstimate);
  bookingForm.addEventListener('submit', (event) => {
    if (!updateBookingEstimate()) {
      event.preventDefault();
    }
  });

  document.querySelectorAll('.delete-order-form').forEach((form) => {
    form.addEventListener('submit', (event) => {
      if (!window.confirm('Kamu yakin ingin menghapus pesanan ini?')) event.preventDefault();
    });
  });

  updateBookingEstimate();
  if (bookingDialog.dataset.open === 'true') bookingDialog.showModal();
}

document.querySelector('#year').textContent = new Date().getFullYear();
