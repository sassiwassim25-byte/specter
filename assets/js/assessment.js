/**
 * Spectre — Body type assessment quiz (10 questions)
 */
(function () {
  'use strict';

  const QUESTIONS = [
    {
      id: 1,
      text: 'How would you describe your shoulder-to-waist ratio?',
      options: {
        A: 'Narrow shoulders and narrow waist — linear frame',
        B: 'Proportional shoulders and waist — athletic V-taper',
        C: 'Broader midsection relative to shoulders — rounder torso',
      },
    },
    {
      id: 2,
      text: 'Which best describes your bone structure?',
      options: {
        A: 'Small wrists/ankles, light bone structure',
        B: 'Medium joints, balanced frame',
        C: 'Larger joints, dense bone structure',
      },
    },
    {
      id: 3,
      text: 'How fast is your metabolism?',
      options: {
        A: 'Very fast — I rarely feel sluggish after meals',
        B: 'Moderate — energy stays fairly stable',
        C: 'Slower — I feel heavy or tired after large meals',
      },
    },
    {
      id: 4,
      text: 'How easily do you gain weight?',
      options: {
        A: 'Very difficult — I struggle to put on mass',
        B: 'Moderate — weight changes with consistent effort',
        C: 'Easy — I gain weight quickly when not careful',
      },
    },
    {
      id: 5,
      text: 'How easily do you lose weight?',
      options: {
        A: 'Very easy — weight drops quickly in a deficit',
        B: 'Moderate — steady progress with consistency',
        C: 'Difficult — fat loss requires strict adherence',
      },
    },
    {
      id: 6,
      text: 'How fast do you build visible muscle?',
      options: {
        A: 'Slow — strength improves before size',
        B: 'Steady — noticeable changes within months',
        C: 'Muscle comes with weight — size follows calories',
      },
    },
    {
      id: 7,
      text: 'How is your recovery between hard sessions?',
      options: {
        A: 'I need extra rest — high frequency drains me',
        B: 'I recover well with 1–2 rest days per week',
        C: 'I handle volume but need conditioning work',
      },
    },
    {
      id: 8,
      text: 'Where do you tend to store body fat first?',
      options: {
        A: 'Minimal fat storage overall',
        B: 'Evenly distributed when gaining',
        C: 'Midsection, hips, or thighs first',
      },
    },
    {
      id: 9,
      text: 'How would you rate your appetite?',
      options: {
        A: 'Low — I forget to eat or feel full quickly',
        B: 'Moderate — appetite matches activity',
        C: 'High — I get hungry often and enjoy large meals',
      },
    },
    {
      id: 10,
      text: 'Which natural build fits you best?',
      options: {
        A: 'Lean and long — hard gainer aesthetic',
        B: 'Athletic and proportional — responds to most training',
        C: 'Stockier build — strong but stores fat easier',
      },
    },
  ];

  const BODY_INFO = {
    ectomorph: {
      label: 'Ectomorph',
      description:
        'Lean frame with a fast metabolism. You excel at relative strength and benefit from lower volume, longer rest, and a caloric surplus to build muscle.',
      traits: [
        'Narrow frame, fast metabolism',
        'Hard to gain muscle mass',
        'Responds best to compound pulls and strength focus',
      ],
    },
    mesomorph: {
      label: 'Mesomorph',
      description:
        'Athletic build with balanced metabolism. You adapt quickly to both strength and skill work with moderate volume and rest.',
      traits: [
        'Proportional, athletic build',
        'Gains muscle and strength steadily',
        'Balanced mix of strength and skill training',
      ],
    },
    endomorph: {
      label: 'Endomorph',
      description:
        'Stronger, denser build with slower metabolism. Higher reps, shorter rest, and conditioning finishers support fat loss and performance.',
      traits: [
        'Stores fat more easily',
        'Gains strength and size readily',
        'Benefits from HIIT, circuits, and core emphasis',
      ],
    },
  };

  const quizForm = document.getElementById('quiz-form');
  const quizViewport = document.getElementById('quiz-viewport');
  const resultCard = document.getElementById('result-card');
  const progressFill = document.getElementById('progress-fill');
  const progressStep = document.getElementById('progress-step');
  const btnPrev = document.getElementById('btn-prev');
  const btnNext = document.getElementById('btn-next');
  const csrfToken = document.getElementById('csrf-token')?.value;
  const apiSaveUrl = document.getElementById('api-save-url')?.value || 'api/assessment-save.php';

  if (!quizForm || !quizViewport) return;

  let currentStep = 0;
  const answers = {};

  function renderSteps() {
    quizViewport.innerHTML = '';
    QUESTIONS.forEach((q, index) => {
      const step = document.createElement('div');
      step.className = 'quiz-step card' + (index === 0 ? ' is-active' : '');
      step.dataset.step = String(index);

      let optionsHtml = '';
      ['A', 'B', 'C'].forEach((letter) => {
        const checked = answers[q.id] === letter ? ' checked' : '';
        optionsHtml += `
          <label class="quiz-option">
            <input type="radio" name="q${q.id}" value="${letter}"${checked} required>
            <span class="quiz-option__letter">${letter}</span>
            <span class="quiz-option__text">${q.options[letter]}</span>
          </label>`;
      });

      step.innerHTML = `
        <h2>${q.text}</h2>
        <div class="quiz-options">${optionsHtml}</div>
      `;
      quizViewport.appendChild(step);

      step.querySelectorAll('input[type="radio"]').forEach((radio) => {
        radio.addEventListener('change', () => {
          answers[q.id] = radio.value;
        });
      });
    });
  }

  const pillsContainer = document.getElementById('assessment-pills');

  function updatePills() {
    if (!pillsContainer) return;
    pillsContainer.innerHTML = '';
    QUESTIONS.forEach((_, index) => {
      const pill = document.createElement('div');
      pill.className = 'assessment-pill';
      pill.textContent = String(index + 1);
      if (index < currentStep) {
        pill.classList.add('completed');
      } else if (index === currentStep) {
        pill.classList.add('current');
      } else {
        pill.classList.add('upcoming');
      }
      pillsContainer.appendChild(pill);
    });
  }

  function updateProgress() {
    const stepNum = currentStep + 1;
    const pct = (stepNum / QUESTIONS.length) * 100;
    if (progressFill) progressFill.style.width = pct + '%';
    if (progressStep) progressStep.textContent = `Question ${stepNum} of ${QUESTIONS.length}`;
    updatePills();
  }

  function getActiveStepEl() {
    return quizViewport.querySelector(`.quiz-step[data-step="${currentStep}"]`);
  }

  function showStep(nextIndex) {
    const currentEl = getActiveStepEl();
    const nextEl = quizViewport.querySelector(`.quiz-step[data-step="${nextIndex}"]`);

    if (currentEl && nextEl && currentEl !== nextEl) {
      currentEl.classList.add('is-exit');
      currentEl.classList.remove('is-active');
      setTimeout(() => {
        currentEl.classList.remove('is-exit');
        nextEl.classList.add('is-active');
      }, 200);
    } else if (nextEl) {
      nextEl.classList.add('is-active');
    }

    currentStep = nextIndex;
    updateProgress();

    if (btnPrev) btnPrev.disabled = currentStep === 0;
    if (btnNext) btnNext.textContent = currentStep === QUESTIONS.length - 1 ? 'See Results' : 'Next';
  }

  function validateCurrentStep() {
    const q = QUESTIONS[currentStep];
    const selected = quizViewport.querySelector(`input[name="q${q.id}"]:checked`);
    if (!selected) {
      showToast('Please select an answer to continue.', 'error');
      return false;
    }
    answers[q.id] = selected.value;
    return true;
  }

  function calculateBodyType() {
    const scores = { A: 0, B: 0, C: 0 };
    Object.values(answers).forEach((letter) => {
      if (scores[letter] !== undefined) scores[letter]++;
    });

    const max = Math.max(scores.A, scores.B, scores.C);
    if (scores.A === max) return 'ectomorph';
    if (scores.B === max) return 'mesomorph';
    return 'endomorph';
  }

  async function showResults() {
    const bodyType = calculateBodyType();
    const info = BODY_INFO[bodyType];

    quizForm.classList.add('hidden');
    resultCard.classList.add('is-visible');

    document.getElementById('result-type').textContent = info.label;
    document.getElementById('result-description').textContent = info.description;

    const traitsList = document.getElementById('result-traits');
    traitsList.innerHTML = '';
    info.traits.forEach((trait) => {
      const li = document.createElement('li');
      li.textContent = trait;
      traitsList.appendChild(li);
    });

    const badge = document.getElementById('result-badge');
    badge.className = 'badge badge-' + bodyType;
    badge.textContent = info.label;

    try {
      const result = await spectreFetch(apiSaveUrl, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ body_type: bodyType, csrf_token: csrfToken }),
      });
      if (!result.ok) {
        showToast('Could not save result locally. You can still register.', 'error');
      }
    } catch (err) {
      showToast('Network error saving result. You can still register.', 'error');
    }
  }

  btnPrev?.addEventListener('click', () => {
    if (currentStep > 0) showStep(currentStep - 1);
  });

  btnNext?.addEventListener('click', () => {
    if (!validateCurrentStep()) return;
    if (currentStep < QUESTIONS.length - 1) {
      showStep(currentStep + 1);
    } else {
      showResults();
    }
  });

  renderSteps();
  updateProgress();
  if (btnPrev) btnPrev.disabled = true;
})();
