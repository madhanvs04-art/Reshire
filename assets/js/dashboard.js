// RESHIRE - Dashboard JavaScript (PHP Backend)

const API_BASE_URL = 'http://localhost/Reshare/api';

// DOM Ready
document.addEventListener('DOMContentLoaded', function() {
    initSidebar();
    checkAuth();
    initVoiceSearch();
    initSearch();
    loadDashboardStats();
    initSkeletonLoader();

    // Prevent auto-scroll on admin/dashboard pages
    if (document.body.classList.contains('admin-body')) {
        window.scrollTo(0, 0);

        setTimeout(() => {
            const activeEl = document.activeElement;
            if (activeEl && activeEl.blur) {
                activeEl.blur();
            }
        }, 100);

        if (window.location.hash) {
            history.replaceState(null, null, ' ');
        }
    }

    // Load candidates only on search page
    if (document.getElementById('candidatesGrid')) {
        loadCandidates();
    }

    // Load subscription data on pricing page
    if (document.getElementById('currentPlan')) {
        loadSubscriptionData();
    }
});

// Sidebar toggle
function initSidebar() {
    const sidebar = document.getElementById('sidebar');
    const overlay = document.getElementById('sidebarOverlay');

    if (!sidebar || !overlay) return;

    overlay.addEventListener('click', function() {
        sidebar.classList.add('-translate-x-full');
        overlay.classList.add('hidden');
    });

    // Set active nav link
    const currentPage = window.location.pathname.split('/').pop() || 'dashboard.html';
    document.querySelectorAll('.sidebar-link').forEach(link => {
        const href = link.getAttribute('href');
        if (href && href.includes(currentPage)) {
            link.classList.add('active');
        }
    });
}

function toggleSidebar() {
    const sidebar = document.getElementById('sidebar');
    const overlay = document.getElementById('sidebarOverlay');

    if (!sidebar || !overlay) return;

    if (sidebar.classList.contains('-translate-x-full')) {
        sidebar.classList.remove('-translate-x-full');
        overlay.classList.remove('hidden');
    } else {
        sidebar.classList.add('-translate-x-full');
        overlay.classList.add('hidden');
    }
}

// Voice search
function initVoiceSearch() {
    const micBtn = document.querySelector('button i.fa-microphone')?.parentElement;
    if (!micBtn) return;

    let isListening = false;

    micBtn.addEventListener('click', function() {
        if ('webkitSpeechRecognition' in window || 'SpeechRecognition' in window) {
            const SpeechRecognition = window.SpeechRecognition || window.webkitSpeechRecognition;
            const recognition = new SpeechRecognition();

            recognition.continuous = false;
            recognition.interimResults = false;

            recognition.onstart = function() {
                isListening = true;
                micBtn.innerHTML = '<i class="fas fa-stop text-red-500"></i>';
                showToast('Listening...', 'info');
            };

            recognition.onresult = function(event) {
                const transcript = event.results[0][0].transcript;
                const searchInput = document.getElementById('aiSearch');
                if (searchInput) {
                    searchInput.value = transcript;
                }
                showToast(`Search: "${transcript}"`, 'info');
            };

            recognition.onerror = function(event) {
                showToast('Voice search error: ' + event.error, 'error');
            };

            recognition.onend = function() {
                isListening = false;
                micBtn.innerHTML = '<i class="fas fa-microphone text-brand-maroon"></i>';
            };

            recognition.start();
        } else {
            showToast('Voice search not supported', 'warning');
        }
    });
}

// Search functionality
function initSearch() {
    const searchInput = document.getElementById('aiSearch');
    if (!searchInput) return;

    searchInput.addEventListener('keypress', function(e) {
        if (e.key === 'Enter') {
            performSearch();
        }
    });
}

async function performSearch() {
    const query = document.getElementById('aiSearch')?.value;
    if (!query?.trim()) {
        showToast('Please enter a search query', 'warning');
        return;
    }

    showToast(`Searching for: "${query}"`, 'info');

    try {
        await fetch(`${API_BASE_URL}/resumes/search?q=${encodeURIComponent(query)}`, {
            headers: getAuthHeader()
        });
    } catch (e) {
        console.error('Failed to save search history', e);
    }

    setTimeout(() => {
        window.location.href = 'candidates.html?q=' + encodeURIComponent(query);
    }, 500);
}

// Load dashboard stats
async function loadDashboardStats() {
    try {
        // Future: Fetch from API
    } catch (error) {
        console.error('Failed to load stats:', error);
    }
}

// Skeleton loader
function initSkeletonLoader() {
    document.querySelectorAll('.skeleton-load').forEach(el => {
        el.classList.add('skeleton');
    });
}

// Load candidates from API
async function loadCandidates() {
    const grid = document.getElementById('candidatesGrid');
    const pagination = document.getElementById('pagination');
    const searchParams = new URLSearchParams(window.location.search);
    const query = searchParams.get('q') || '';

    const skills = document.getElementById('filterSkills')?.value;
    const location = document.getElementById('filterLocation')?.value;

    let url = `${API_BASE_URL}/resumes?`;
    if (query) url += `q=${encodeURIComponent(query)}&`;

    try {
        const response = await fetch(url, {
            headers: getAuthHeader()
        });

        const data = await response.json();

        if (!response.ok) {
            showToast(data.error || 'Failed to load candidates', 'error');
            return;
        }

        document.getElementById('resultsCount').textContent = data.pagination.total;
        grid.innerHTML = '';

        if (data.data.length === 0) {
            grid.innerHTML = `
                <div class="col-span-full text-center py-12">
                    <i class="fas fa-search text-gray-300 text-5xl mb-4"></i>
                    <p class="text-brand-dark-text">No candidates found</p>
                </div>
            `;
            pagination.classList.add('hidden');
            return;
        }

        data.data.forEach(candidate => {
            grid.appendChild(createCandidateCard(candidate));
        });

        renderPagination(data.pagination);
        pagination.classList.remove('hidden');

        document.querySelectorAll('.skeleton-load').forEach(el => el.classList.remove('skeleton'));

    } catch (error) {
        console.error('Error loading candidates:', error);
        showToast('Failed to load candidates', 'error');
    }
}

// Create candidate card HTML
function createCandidateCard(candidate) {
    const matchScore = candidate.quality_score || Math.floor(Math.random() * 30 + 70);
    const skills = candidate.skills?.slice(0, 3) || [];

    const div = document.createElement('div');
    div.className = 'bg-white rounded-2xl shadow-lg overflow-hidden candidate-card border border-brand-border-gray';
    div.innerHTML = `
        <div class="p-6">
            <div class="flex items-start justify-between mb-4">
                <div class="flex items-center space-x-4">
                    <img src="https://randomuser.me/api/portraits/seed/${candidate.id}.jpg" alt="Candidate" class="w-16 h-16 rounded-full border-2 border-brand-maroon">
                    <div>
                        <h3 class="font-bold text-lg text-brand-dark-text">${candidate.candidate_name}</h3>
                        <p class="text-gray-600 text-sm">${candidate.current_job_title || 'Professional'}</p>
                        <p class="text-gray-500 text-xs"><i class="fas fa-map-marker-alt mr-1"></i> ${candidate.current_location || 'Location not specified'}</p>
                    </div>
                </div>
            </div>
            <div class="mb-4">
                <div class="flex items-center justify-between mb-2">
                    <span class="text-sm font-medium text-brand-dark-text">AI Match Score</span>
                    <span class="text-sm font-bold ${matchScore >= 80 ? 'match-high' : matchScore >= 60 ? 'match-med' : 'match-low'}">${matchScore}%</span>
                </div>
                <div class="w-full bg-brand-light-gray rounded-full h-2">
                    <div class="bg-gradient-to-r from-brand-maroon to-brand-deep-red h-2 rounded-full" style="width: ${matchScore}%"></div>
                </div>
            </div>
            <div class="flex flex-wrap gap-2 mb-4">
                ${skills.map(skill => `<span class="px-3 py-1 bg-brand-light-gray text-brand-dark-text rounded-full text-xs">${skill}</span>`).join('')}
            </div>
            <div class="flex items-center text-sm text-gray-600 mb-4">
                <i class="fas fa-briefcase mr-2"></i> ${candidate.experience_years || 0}+ years experience
            </div>
            <div class="flex space-x-2">
                <button onclick="viewResume(${candidate.id})" class="flex-1 border border-brand-deep-red text-brand-deep-red py-2.5 rounded-xl hover:bg-gradient-to-r hover:from-brand-maroon hover:to-brand-deep-red hover:text-white transition">
                    <i class="fas fa-eye mr-2"></i> View Resume
                </button>
                <button onclick="saveCandidate(${candidate.id})" class="flex-1 bg-gradient-to-r from-brand-maroon to-brand-deep-red py-2.5 rounded-xl text-white font-semibold hover:opacity-90 transition">
                    <i class="fas fa-bookmark mr-2"></i> Shortlist
                </button>
            </div>
        </div>
    `;
    return div;
}

// Render pagination
function renderPagination(pagination) {
    const paginationEl = document.getElementById('pagination');
    paginationEl.innerHTML = '';
    const { page, pages } = pagination;

    if (pages <= 1) return;

    const prevBtn = document.createElement('button');
    prevBtn.className = 'px-4 py-2 border border-brand-border-gray rounded-lg hover:bg-brand-light-gray disabled:opacity-50';
    prevBtn.innerHTML = '<i class="fas fa-chevron-left"></i>';
    prevBtn.disabled = page === 1;
    prevBtn.onclick = () => goToPage(page - 1);
    paginationEl.appendChild(prevBtn);

    for (let i = 1; i <= pages; i++) {
        if (i === 1 || i === pages || (i >= page - 1 && i <= page + 1)) {
            const btn = document.createElement('button');
            btn.className = `px-4 py-2 rounded-lg ${i === page ? 'bg-gradient-to-r from-brand-maroon to-brand-deep-red text-white' : 'border border-brand-border-gray hover:bg-brand-light-gray'}`;
            btn.textContent = i;
            btn.onclick = () => goToPage(i);
            paginationEl.appendChild(btn);
        } else if (i === page - 2 || i === page + 2) {
            const dots = document.createElement('span');
            dots.textContent = '...';
            dots.className = 'px-2';
            paginationEl.appendChild(dots);
        }
    }

    const nextBtn = document.createElement('button');
    nextBtn.className = 'px-4 py-2 border border-brand-border-gray rounded-lg hover:bg-brand-light-gray disabled:opacity-50';
    nextBtn.innerHTML = '<i class="fas fa-chevron-right"></i>';
    nextBtn.disabled = page === pages;
    nextBtn.onclick = () => goToPage(page + 1);
    paginationEl.appendChild(nextBtn);
}

function goToPage(page) {
    const url = new URL(window.location);
    url.searchParams.set('page', page);
    window.history.pushState({}, '', url);
    loadCandidates();
}

async function viewResume(resumeId) {
    try {
        const response = await fetch(`${API_BASE_URL}/resumes/${resumeId}`, {
            headers: getAuthHeader()
        });
        const data = await response.json();
        if (response.ok) {
            showToast('Resume loaded', 'info');
        } else {
            showToast(data.error || 'Failed', 'error');
        }
    } catch (error) {
        showToast('Failed to load resume', 'error');
    }
}

async function saveCandidate(resumeId) {
    try {
        const response = await fetch(`${API_BASE_URL}/saved/${resumeId}`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                ...getAuthHeader()
            },
            body: JSON.stringify({ notes: '', tags: [] })
        });

        const data = await response.json();
        if (response.ok) {
            showToast('Candidate saved to shortlist!', 'success');
        } else {
            showToast(data.error || 'Failed to save candidate', 'error');
        }
    } catch (error) {
        showToast('Failed to save candidate', 'error');
    }
}

function clearFilters() {
    document.getElementById('filterSkills').value = '';
    document.getElementById('filterExperience').value = '';
    document.getElementById('filterLocation').value = '';
    document.getElementById('sortBy').value = 'match_desc';
    loadCandidates();
}

function applyFilters() {
    loadCandidates();
}

// Load subscription data on pricing page
async function loadSubscriptionData() {
    try {
        const response = await fetch(`${API_BASE_URL}/subscriptions/current`, {
            headers: getAuthHeader()
        });
        const data = await response.json();

        if (response.ok && data.subscription) {
            document.getElementById('currentPlan').textContent = data.subscription.plan_type.charAt(0).toUpperCase() + data.subscription.plan_type.slice(1);
            document.getElementById('billingDate').textContent = new Date(data.subscription.current_period_end).toLocaleDateString('en-US', { month: 'long', day: 'numeric', year: 'numeric' });
        }
    } catch (error) {
        console.error('Failed to load subscription:', error);
    }
}

function subscribe(plan) {
    fetch(`${API_BASE_URL}/subscriptions/create-order`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', ...getAuthHeader() },
        body: JSON.stringify({ plan: plan })
    })
    .then(res => res.json())
    .then(data => {
        if (data.error) {
            showToast(data.error, 'error');
            return;
        }

        const options = {
            key: data.key_id,
            amount: data.amount * 100,
            currency: data.currency,
            name: 'RESHIRE',
            description: `${plan.toUpperCase()} Plan Subscription`,
            order_id: data.order_id,
            handler: function(response) {
                verifyPayment(response, plan);
            },
            prefill: { name: '', email: '', contact: '' },
            theme: { color: '#5A0B00' }
        };

        if (typeof Razorpay !== 'undefined') {
            const rzp = new Razorpay(options);
            rzp.open();
        } else {
            showToast('Payment gateway loading...', 'info');
        }
    })
    .catch(err => {
        showToast('Failed to create order', 'error');
    });
}

function verifyPayment(paymentData, plan) {
    fetch(`${API_BASE_URL}/subscriptions/verify`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', ...getAuthHeader() },
        body: JSON.stringify(paymentData)
    })
    .then(res => res.json())
    .then(data => {
        if (data.error) {
            showToast(data.error, 'error');
        } else {
            showToast('Payment successful! Plan activated.', 'success');
            setTimeout(() => {
                window.location.reload();
            }, 2000);
        }
    })
    .catch(err => {
        showToast('Verification failed', 'error');
    });
}

// Toast helper
function showToast(message, type = 'success') {
    const container = document.getElementById('toastContainer');
    if (!container) return;

    const toast = document.createElement('div');
    const icons = {
        success: 'check-circle',
        error: 'exclamation-circle',
        info: 'circle',
        warning: 'triangle'
    };

    toast.className = `toast toast-${type} p-4 rounded-xl shadow-lg flex items-center space-x-3 z-50`;
    toast.style.background = type === 'success' ? 'linear-gradient(135deg, #5A0B00 0%, #A61C00 100%)' :
                           type === 'error' ? '#DC2626' :
                           type === 'warning' ? '#D97706' :
                           'linear-gradient(135deg, #5A0B00 0%, #A61C00 100%)';
    toast.style.color = 'white';

    toast.innerHTML = `
        <i class="fas fa-${icons[type]} text-xl"></i>
        <span>${message}</span>
    `;

    container.appendChild(toast);

    setTimeout(() => {
        toast.style.opacity = '0';
        toast.style.transform = 'translateX(100%)';
        toast.style.transition = 'all 0.3s ease';
        setTimeout(() => toast.remove(), 300);
    }, 3000);
}

// Export
window.toggleSidebar = toggleSidebar;
window.voiceSearch = voiceSearch;
window.performSearch = performSearch;
window.showToast = showToast;
window.isAuthenticated = isAuthenticated;
window.getAuthHeader = getAuthHeader;
window.loadCandidates = loadCandidates;
window.viewResume = viewResume;
window.saveCandidate = saveCandidate;
window.loadSubscriptionData = loadSubscriptionData;
window.subscribe = subscribe;
window.clearFilters = clearFilters;
window.applyFilters = applyFilters;
window.goToPage = goToPage;