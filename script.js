(function () {
  const form = document.getElementById('admission-form');
  const steps = Array.from(form.querySelectorAll('.form-step'));
  const railSteps = Array.from(document.querySelectorAll('.rail .step'));
  let currentStep = 0;

  const REVIEW_STEP_INDEX = 3;

  const SUBJECT_LABELS = {
    'english-language': 'English Language',
    'mathematics': 'Mathematics',
    'physics': 'Physics',
    'chemistry': 'Chemistry',
    'biology': 'Biology',
    'agricultural-science': 'Agricultural Science',
    'economics': 'Economics',
    'government': 'Government',
    'geography': 'Geography',
    'literature-in-english': 'Literature in English',
    'history': 'History',
    'civic-education': 'Civic Education',
    'crs': 'Christian Religious Studies',
    'irs': 'Islamic Religious Studies',
    'financial-accounting': 'Financial Accounting',
    'commerce': 'Commerce',
    'book-keeping': 'Book Keeping',
    'marketing': 'Marketing',
    'further-mathematics': 'Further Mathematics',
    'computer-studies': 'Computer Studies / ICT',
    'technical-drawing': 'Technical Drawing',
    'food-and-nutrition': 'Food and Nutrition',
    'fine-arts': 'Fine Arts',
    'music': 'Music',
    'yoruba': 'Yoruba',
    'igbo': 'Igbo',
    'hausa': 'Hausa',
    'french': 'French'
  };

  function showStep(index) {
    steps.forEach((step, i) => {
      step.classList.toggle('is-active', i === index);
    });

    railSteps.forEach((railStep, i) => {
      railStep.classList.toggle('is-active', i === index);
      railStep.classList.toggle('is-complete', i < index);
    });

    if (index === REVIEW_STEP_INDEX) {
      populateReview();
    }

    // Move focus to the new step's heading so keyboard and screen-reader
    // users land at the top of the new content instead of staying on
    // the now-hidden "Continue" button.
    const heading = steps[index].querySelector('h1');
    if (heading) {
      heading.setAttribute('tabindex', '-1');
      heading.focus();
    }

    window.scrollTo({ top: 0, behavior: 'smooth' });
    currentStep = index;
  }

  function stepIsValid(step) {
    const fields = step.querySelectorAll('input, select, textarea');
    let valid = true;
    fields.forEach((field) => {
      if (!field.checkValidity()) {
        valid = false;
        field.reportValidity();
      }
    });
    return valid;
  }

  function addRow(list, label, value) {
    const row = document.createElement('div');

    const dt = document.createElement('dt');
    dt.textContent = label;

    const dd = document.createElement('dd');
    dd.textContent = value && value.trim() !== '' ? value : '—';

    row.appendChild(dt);
    row.appendChild(dd);
    list.appendChild(row);
  }

  function fieldValue(name) {
    const field = form.querySelector(`[name="${name}"]`);
    if (!field) return '';
    if (field.tagName === 'SELECT') {
      const option = field.options[field.selectedIndex];
      return option ? option.textContent : field.value;
    }
    return field.value;
  }

  function populateReview() {
    // Biodata
    const biodata = document.getElementById('review-biodata');
    biodata.innerHTML = '';
    const fullName = [fieldValue('firstname'), fieldValue('othernames'), fieldValue('surname')]
      .filter(Boolean)
      .join(' ');
    addRow(biodata, 'Full name', fullName);
    addRow(biodata, 'Date of birth', fieldValue('dob'));
    addRow(biodata, 'Gender', fieldValue('gender'));
    addRow(biodata, 'Nationality', fieldValue('nationality'));
    addRow(biodata, 'State of origin', fieldValue('stateOfOrigin'));
    addRow(biodata, 'LGA', fieldValue('lga'));
    addRow(biodata, 'Phone number', fieldValue('phone'));
    addRow(biodata, 'Email address', fieldValue('email'));
    addRow(biodata, 'Home address', fieldValue('address'));
    addRow(biodata, 'Next of kin', fieldValue('kinName'));
    addRow(biodata, 'Next of kin phone', fieldValue('kinPhone'));

    // Examination grades
    const exam = document.getElementById('review-exam');
    exam.innerHTML = '';
    addRow(exam, 'Examination body', fieldValue('examType'));
    addRow(exam, 'Examination number', fieldValue('examNumber'));
    addRow(exam, 'Examination year', fieldValue('examYear'));

    const subjectSelects = form.querySelectorAll('select[name="subject[]"]');
    const gradeSelects = form.querySelectorAll('select[name="grade[]"]');
    let hasSubject = false;

    subjectSelects.forEach((subjectSelect, i) => {
      const subjectValue = subjectSelect.value;
      const gradeValue = gradeSelects[i] ? gradeSelects[i].value : '';
      if (subjectValue && gradeValue) {
        hasSubject = true;
        addRow(exam, SUBJECT_LABELS[subjectValue] || subjectValue, gradeValue);
      }
    });

    if (!hasSubject) {
      addRow(exam, 'Subjects', 'No subjects entered yet');
    }

    // JAMB result
    const jamb = document.getElementById('review-jamb');
    jamb.innerHTML = '';
    addRow(jamb, 'Registration number', fieldValue('jambRegNo'));
    addRow(jamb, 'Total score', fieldValue('jambScore'));
  }

  form.addEventListener('click', (event) => {
    const button = event.target.closest('[data-action], [data-jump]');
    if (!button) return;

    if (button.dataset.jump !== undefined) {
      showStep(Number(button.dataset.jump));
      return;
    }

    const action = button.dataset.action;

    if (action === 'next') {
      if (!stepIsValid(steps[currentStep])) return;
      if (currentStep < steps.length - 1) {
        showStep(currentStep + 1);
      }
    }

    if (action === 'back' && currentStep > 0) {
      showStep(currentStep - 1);
    }
  });

  form.addEventListener('submit', (event) => {
    if (!stepIsValid(steps[currentStep])) {
      event.preventDefault();
      return;
    }
    // Validation passed — let the browser submit normally to process.php.
  });
})();

