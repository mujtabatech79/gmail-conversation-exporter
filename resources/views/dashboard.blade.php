<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
    <title>FlowMail · Gmail Conversation Exporter</title>
    <!-- Tailwind + Font Awesome + Google Fonts -->
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:opsz,wght@14..32,300;14..32,400;14..32,500;14..32,600;14..32,700&display=swap" rel="stylesheet">
    <style>
        * { font-family: 'Inter', system-ui, -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif; }
        body {
            background: linear-gradient(135deg, #eef2f7 0%, #d9e2ec 100%);
        }
        .glass-card {
            backdrop-filter: blur(2px);
            transition: all 0.2s ease;
        }
        .input-focus:focus {
            box-shadow: 0 0 0 4px rgba(220, 38, 38, 0.15);
            border-color: #dc2626;
        }
        .btn-gradient {
            background: linear-gradient(105deg, #059669 0%, #10b981 100%);
            transition: transform 0.15s ease, box-shadow 0.2s;
        }
        .btn-gradient:hover {
            transform: translateY(-1px);
            box-shadow: 0 12px 20px -12px rgba(5, 150, 105, 0.4);
        }
        .btn-gradient:active {
            transform: translateY(1px);
        }
        .animate-pulse-slow {
            animation: pulseSlow 2s cubic-bezier(0.4, 0, 0.6, 1) infinite;
        }
        @keyframes pulseSlow {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.7; }
        }
        .feature-icon {
            background: rgba(255,255,240,0.2);
            backdrop-filter: blur(4px);
        }
        .conversation-preview {
            background: rgba(255,255,255,0.5);
        }
    </style>
</head>
<body class="min-h-screen antialiased">

    <div class="container mx-auto px-4 py-6 md:py-10 max-w-4xl">
        <!-- header / dashboard card -->
        <div class="relative">
            <!-- decorative blur circle -->
            <div class="absolute -top-20 -right-20 w-64 h-64 bg-red-200/30 rounded-full blur-3xl pointer-events-none"></div>
            <div class="absolute -bottom-16 -left-16 w-72 h-72 bg-emerald-200/20 rounded-full blur-3xl pointer-events-none"></div>
            
            <div class="bg-white/90 backdrop-blur-sm rounded-3xl shadow-2xl overflow-hidden border border-white/50 transition-all">
                <!-- modern gradient header with glassmorphism -->
                <div class="relative bg-gradient-to-r from-[#b91c1c] via-[#dc2626] to-[#ef4444] px-6 py-5 flex flex-col sm:flex-row justify-between items-center gap-3">
                    <div class="flex items-center gap-3">
                        <div class="bg-white/20 p-2 rounded-xl backdrop-blur-sm">
                            <i class="fas fa-envelope-open-text text-white text-xl"></i>
                        </div>
                        <div>
                            <h1 class="text-white text-2xl md:text-3xl font-extrabold tracking-tight">FlowMail <span class="font-medium text-red-100">Exporter</span></h1>
                            <p class="text-red-100 text-sm opacity-90">Gmail conversation archive · JSON ready</p>
                        </div>
                    </div>
                    <form action="{{ route('logout') }}" method="POST" class="inline">
                        @csrf
                        <button type="submit" class="group flex items-center gap-2 bg-white/10 hover:bg-white/20 backdrop-blur-sm text-white px-5 py-2 rounded-xl transition-all duration-200 border border-white/20 hover:border-white/40">
                            <i class="fas fa-sign-out-alt text-sm group-hover:translate-x-0.5 transition"></i>
                            <span class="font-medium">Logout</span>
                        </button>
                    </form>
                </div>
                
                <div class="p-6 md:p-8">
                    <!-- user status card with icon -->
                    <div class="flex items-start gap-4 bg-gradient-to-r from-blue-50/80 to-indigo-50/60 rounded-2xl p-5 mb-8 border border-blue-100 shadow-sm">
                        <div class="bg-blue-100 p-3 rounded-full text-blue-700">
                            <i class="fas fa-user-circle text-2xl"></i>
                        </div>
                        <div>
                            <p class="text-gray-500 text-xs uppercase tracking-wide font-semibold">Authenticated account</p>
                            <p class="text-gray-800 font-bold text-lg break-all">{{ Auth::user()->email ?? 'user@example.com' }}</p>
                            <div class="flex items-center gap-2 mt-1">
                                <span class="inline-flex items-center gap-1 text-xs bg-green-100 text-green-700 px-2 py-0.5 rounded-full"><i class="fas fa-check-circle text-[10px]"></i> Active session</span>
                                <span class="inline-flex items-center gap-1 text-xs bg-gray-100 text-gray-600 px-2 py-0.5 rounded-full"><i class="fas fa-lock"></i> read‑only scope</span>
                            </div>
                        </div>
                    </div>
                    
                    @if(session('error'))
                        <div class="mb-6 bg-red-50 border-l-4 border-red-500 text-red-800 px-5 py-4 rounded-xl flex items-start gap-3 shadow-sm">
                            <i class="fas fa-exclamation-triangle text-red-500 mt-0.5"></i>
                            <div class="flex-1">
                                <p class="font-semibold">Export failed</p>
                                <p class="text-sm">{{ session('error') }}</p>
                            </div>
                            <button onclick="this.parentElement.style.display='none'" class="text-red-400 hover:text-red-600"><i class="fas fa-times"></i></button>
                        </div>
                    @endif
                    
                    <!-- main export form with modern style -->
                    <form action="{{ route('export.json') }}" method="POST" id="exportForm" class="space-y-7">
                        @csrf
                        <div class="relative">
                            <label for="target_email" class="block text-gray-700 font-semibold text-base mb-2 flex items-center gap-2">
                                <i class="fas fa-at text-red-500"></i>
                                <span>Recipient email address</span>
                                <span class="bg-gray-200 text-gray-600 text-xs px-2 py-0.5 rounded-full">conversation partner</span>
                            </label>
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                                    <i class="fas fa-envelope text-gray-400"></i>
                                </div>
                                <input type="email" 
                                       name="target_email" 
                                       id="target_email" 
                                       required
                                       placeholder="friend@gmail.com / colleague@company.com"
                                       class="w-full pl-11 pr-4 py-3.5 border-2 border-gray-200 rounded-xl focus:outline-none focus:border-red-400 input-focus transition-all bg-gray-50/50 text-gray-800 placeholder:text-gray-400 font-medium">
                            </div>
                            <div class="flex items-center gap-2 mt-2 text-sm text-gray-500">
                                <i class="fas fa-exchange-alt text-xs"></i>
                                <span>Full two‑way conversation between <strong class="text-gray-700">you</strong> and this recipient will be exported (both sent & received)</span>
                            </div>
                        </div>
                        
                        <!-- extra metadata preview & tips -->
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm bg-gray-50/70 p-4 rounded-xl border border-gray-100">
                            <div class="flex items-center gap-3">
                                <i class="fas fa-file-code text-emerald-600 text-lg"></i>
                                <div>
                                    <p class="font-medium text-gray-800">JSON structure</p>
                                    <p class="text-gray-500 text-xs">thread ID, subject, date, body snippet, full conversation</p>
                                </div>
                            </div>
                            <div class="flex items-center gap-3">
                                <i class="fas fa-shield-alt text-blue-600 text-lg"></i>
                                <div>
                                    <p class="font-medium text-gray-800">Privacy first</p>
                                    <p class="text-gray-500 text-xs">No permanent storage · direct download from Gmail API</p>
                                </div>
                            </div>
                        </div>
                        
                        <button type="submit" 
                                id="exportBtn"
                                class="btn-gradient w-full text-white font-bold py-4 rounded-xl shadow-md flex items-center justify-center gap-3 text-lg transition-all duration-200">
                            <i class="fas fa-download text-white text-lg"></i>
                            <span>Export conversation as JSON</span>
                        </button>
                    </form>
                    
                    <!-- dynamic loading indicator (hidden by default) -->
                    <div id="loading" class="hidden mt-7 bg-white/80 rounded-xl p-5 border border-gray-200 shadow-sm">
                        <div class="flex flex-col items-center justify-center gap-3">
                            <div class="relative">
                                <div class="w-12 h-12 border-4 border-gray-200 border-t-red-500 rounded-full animate-spin"></div>
                                <div class="absolute inset-0 flex items-center justify-center">
                                    <i class="fas fa-envelope text-red-400 text-sm animate-pulse"></i>
                                </div>
                            </div>
                            <div class="text-center">
                                <p class="font-semibold text-gray-800">Fetching conversation from Gmail</p>
                                <p class="text-sm text-gray-500 mt-1">Scanning inbox & sent items ... this might take a few seconds</p>
                                <div class="flex justify-center gap-1 mt-3">
                                    <div class="w-2 h-2 bg-red-400 rounded-full animate-pulse"></div>
                                    <div class="w-2 h-2 bg-red-400 rounded-full animate-pulse delay-150"></div>
                                    <div class="w-2 h-2 bg-red-400 rounded-full animate-pulse delay-300"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- decorative note - features and tips -->
                    <div class="mt-10 pt-6 border-t border-gray-100 grid grid-cols-1 md:grid-cols-3 gap-4 text-xs text-gray-500">
                        <div class="flex items-center gap-2">
                            <i class="fas fa-history text-gray-400"></i>
                            <span>Preserves email threading & metadata</span>
                        </div>
                        <div class="flex items-center gap-2">
                            <i class="fas fa-code-branch text-gray-400"></i>
                            <span>Full headers & plain-text content</span>
                        </div>
                        <div class="flex items-center gap-2">
                            <i class="fas fa-database text-gray-400"></i>
                            <span>Download triggered via secure API</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- footer + extra visual -->
        <div class="mt-8 flex flex-wrap justify-between items-center gap-3 text-sm text-gray-500/80">
            <div class="flex items-center gap-2 bg-white/40 backdrop-blur-sm px-4 py-2 rounded-full">
                <i class="fas fa-lock text-emerald-600"></i>
                <span>🔒 Read-only Gmail access | OAuth secured</span>
            </div>
            <div class="flex items-center gap-3">
                <i class="fas fa-cloud-upload-alt"></i>
                <span>Your emails are never stored permanently · direct JSON export</span>
            </div>
        </div>
    </div>

    <!-- enhanced JS with micro-interactions + better feedback -->
    <script>
        (function() {
            const form = document.getElementById('exportForm');
            const exportBtn = document.getElementById('exportBtn');
            const loadingDiv = document.getElementById('loading');
            const emailInput = document.getElementById('target_email');
            
            // store original button content to restore if needed (though redirect will happen)
            function setLoadingState() {
                if (!exportBtn) return;
                // disable & store original HTML
                exportBtn.disabled = true;
                exportBtn.classList.add('opacity-80', 'cursor-wait');
                exportBtn.innerHTML = `
                    <svg class="animate-spin h-5 w-5 text-white mr-2" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                    </svg>
                    <span>Processing conversation ...</span>
                `;
                if (loadingDiv) {
                    loadingDiv.classList.remove('hidden');
                    loadingDiv.scrollIntoView({ behavior: 'smooth', block: 'center' });
                }
            }
            
            // realtime email validation + nice visual feedback
            if (emailInput) {
                emailInput.addEventListener('input', function(e) {
                    const isValid = e.target.checkValidity();
                    if (isValid && e.target.value.length > 3) {
                        e.target.classList.remove('border-gray-200', 'border-red-300');
                        e.target.classList.add('border-green-400', 'bg-green-50/30');
                    } else if (e.target.value.length > 0 && !isValid) {
                        e.target.classList.remove('border-green-400', 'border-gray-200');
                        e.target.classList.add('border-red-300', 'bg-red-50/20');
                    } else {
                        e.target.classList.remove('border-green-400', 'border-red-300');
                        e.target.classList.add('border-gray-200');
                        e.target.classList.remove('bg-green-50/30', 'bg-red-50/20');
                    }
                });
            }
            
            // handle form submit: show loading & disable double click
            if (form) {
                form.addEventListener('submit', function(event) {
                    // basic client side validation for email
                    const email = emailInput?.value.trim();
                    if (!email || !email.includes('@') || !email.includes('.')) {
                        event.preventDefault();
                        // show quick error message (temporary)
                        let errorDiv = document.querySelector('.client-error');
                        if (!errorDiv) {
                            const err = document.createElement('div');
                            err.className = 'client-error mt-3 bg-amber-50 border-l-4 border-amber-500 text-amber-800 px-4 py-3 rounded-lg flex items-start gap-2 text-sm';
                            err.innerHTML = `<i class="fas fa-exclamation-circle mt-0.5"></i><span>Please enter a valid recipient email address (e.g., name@example.com).</span>`;
                            form.parentNode.insertBefore(err, form.nextSibling);
                            setTimeout(() => err.remove(), 4000);
                        }
                        return false;
                    }
                    setLoadingState();
                    // allow submission to continue (POST to export route)
                    return true;
                });
            }
            
            // Extra safety: if user navigates back, don't stuck disabled (edge)
            window.addEventListener('pageshow', function() {
                if (exportBtn && exportBtn.disabled) {
                    exportBtn.disabled = false;
                    exportBtn.classList.remove('opacity-80', 'cursor-wait');
                    exportBtn.innerHTML = `
                        <i class="fas fa-download text-white text-lg mr-2"></i>
                        <span>Export conversation as JSON</span>
                    `;
                }
                if (loadingDiv) loadingDiv.classList.add('hidden');
            });
            
            // interactive tooltip style for preview (cosmetic)
            const tooltips = document.querySelectorAll('[data-tip]');
            tooltips.forEach(el => {
                el.addEventListener('mouseenter', (e) => {
                    // could add tiny tooltip but not required, just for elegance
                });
            });
            
            // additional micro interaction: if export was triggered from session error reset styles
            const urlParams = new URLSearchParams(window.location.search);
            if (urlParams.has('error') || document.querySelector('.bg-red-50')) {
                // just ensure button is not stuck if error shown
                if (exportBtn) {
                    exportBtn.disabled = false;
                    exportBtn.classList.remove('opacity-80', 'cursor-wait');
                    exportBtn.innerHTML = `
                        <i class="fas fa-download text-white text-lg mr-2"></i>
                        <span>Export conversation as JSON</span>
                    `;
                }
                if (loadingDiv) loadingDiv.classList.add('hidden');
            }
        })();
    </script>
    
    <!-- additional styles for better responsiveness and modern look -->
    <style>
        input:-webkit-autofill,
        input:-webkit-autofill:focus {
            transition: background-color 600000s 0s, color 600000s 0s;
        }
        ::selection {
            background: #fee2e2;
            color: #b91c1c;
        }
        .btn-gradient {
            background-size: 200% auto;
            transition: all 0.3s;
        }
        .btn-gradient:hover {
            background-position: right center;
        }
        @media (max-width: 640px) {
            .rounded-3xl {
                border-radius: 1.5rem;
            }
        }
    </style>
</body>
</html>