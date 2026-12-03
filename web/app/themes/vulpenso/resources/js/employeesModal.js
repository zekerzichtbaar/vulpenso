/**
 * Employees Modal
 * Opent een pop-up met foto, naam, functie en beschrijving van een medewerker.
 * Gedreven door data-attributes, in lijn met whatsappModal.js.
 */

export function initEmployeesModal() {
  const group = document.querySelector('[data-employee-modal-group]');
  if (!group) return;

  const cards = group.querySelectorAll('[data-employee-modal]');
  const triggers = document.querySelectorAll('[data-employee-modal-target]');
  if (!triggers.length) return;

  const lenis = () => window.__locomotiveScroll?.lenisInstance;

  function openModal(id) {
    const card = group.querySelector(`[data-employee-modal="${id}"]`);
    if (!card) return;

    // Sluit eventuele andere open modals binnen de groep
    cards.forEach((c) => c.setAttribute('data-employee-modal-status', 'not-active'));

    card.setAttribute('data-employee-modal-status', 'active');
    group.setAttribute('data-employee-modal-group-status', 'active');
    document.body.classList.add('employees-modal-open');

    // Scroll vergrendelen: Lenis pauzeren + native scroll (touch) via body-class
    lenis()?.stop();
  }

  function closeModal() {
    cards.forEach((c) => c.setAttribute('data-employee-modal-status', 'not-active'));
    group.setAttribute('data-employee-modal-group-status', 'not-active');
    document.body.classList.remove('employees-modal-open');

    lenis()?.start();
  }

  // Openen via klik of toetsenbord (Enter / Space)
  triggers.forEach((trigger) => {
    const id = trigger.getAttribute('data-employee-modal-target');

    trigger.addEventListener('click', () => openModal(id));

    trigger.addEventListener('keydown', (event) => {
      if (event.key === 'Enter' || event.key === ' ' || event.key === 'Spacebar') {
        event.preventDefault();
        openModal(id);
      }
    });
  });

  // Sluiten via overlay / sluitknop
  group.querySelectorAll('[data-employee-modal-close]').forEach((closeBtn) => {
    closeBtn.addEventListener('click', closeModal);
  });

  // Sluiten met Escape
  document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape' || event.keyCode === 27) {
      if (group.getAttribute('data-employee-modal-group-status') === 'active') {
        closeModal();
      }
    }
  });
}
