<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contact Us - Online Ticket Management System</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        * {
            box-sizing: border-box;
        }

        html {
            scroll-behavior: smooth;
        }

        body {
            font-family: "Plus Jakarta Sans", -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            margin: 0;
            padding: 0;
            overflow-x: hidden;
            background: #0a0a0a;
            color: #ffffff;
            position: relative;
        }

        /* New custom spacing class */
        .main-container-spacing {
            padding-top: 5rem; /* Equivalent to pt-20 */
            padding-bottom: 5rem;
        }

        /* Animated background */
        .bg-animated {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            z-index: -2;
            background: linear-gradient(
                45deg,
                #0a0a0a 0%,
                #1a1a2e 25%,
                #16213e 50%,
                #0f3460 75%,
                #0a0a0a 100%
            );
            background-size: 400% 400%;
            animation: gradientShift 15s ease infinite;
        }

        @keyframes gradientShift {
            0% { background-position: 0% 50%; }
            50% { background-position: 100% 50%; }
            100% { background-position: 0% 50%; }
        }

        /* Enhanced floating particles */
        .particle {
            position: absolute;
            border-radius: 50%;
            animation: float 8s ease-in-out infinite;
            pointer-events: none;
            z-index: -1;
        }

        .particle:nth-child(1) { 
            top: 15%; left: 15%; width: 6px; height: 6px; 
            background: rgba(94, 234, 212, 0.7); animation-delay: 0s; 
        }
        .particle:nth-child(2) { 
            top: 65%; left: 75%; width: 4px; height: 4px; 
            background: rgba(56, 189, 248, 0.6); animation-delay: 1.5s; 
        }
        .particle:nth-child(3) { 
            top: 35%; left: 45%; width: 8px; height: 8px; 
            background: rgba(245, 158, 11, 0.5); animation-delay: 3s; 
        }
        .particle:nth-child(4) { 
            top: 85%; left: 25%; width: 5px; height: 5px; 
            background: rgba(168, 85, 247, 0.6); animation-delay: 4.5s; 
        }
        .particle:nth-child(5) { 
            top: 10%; left: 85%; width: 7px; height: 7px; 
            background: rgba(34, 197, 94, 0.5); animation-delay: 2s; 
        }

        @keyframes float {
            0%, 100% { 
                transform: translateY(0px) translateX(0px) rotate(0deg); 
                opacity: 0.7; 
            }
            25% { 
                transform: translateY(-30px) translateX(15px) rotate(90deg); 
                opacity: 1; 
            }
            50% { 
                transform: translateY(-15px) translateX(-20px) rotate(180deg); 
                opacity: 0.8; 
            }
            75% { 
                transform: translateY(-40px) translateX(10px) rotate(270deg); 
                opacity: 1; 
            }
        }

        /* Glass morphism card */
        .glass-card {
            background: rgba(255, 255, 255, 0.06);
            backdrop-filter: blur(25px);
            border: 1px solid rgba(255, 255, 255, 0.12);
            box-shadow: 
                0 25px 45px rgba(0, 0, 0, 0.4),
                0 0 0 1px rgba(255, 255, 255, 0.05) inset;
            border-radius: 28px;
            transition: all 0.5s cubic-bezier(0.25, 0.46, 0.45, 0.94);
            position: relative;
            overflow: hidden;
        }

        .glass-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(94, 234, 212, 0.1), transparent);
            transition: left 0.8s ease;
            z-index: 1;
        }

        .glass-card:hover::before {
            left: 100%;
        }

        .glass-card:hover {
            transform: translateY(-12px) scale(1.02);
            box-shadow: 
                0 40px 80px rgba(0, 0, 0, 0.5),
                0 0 0 1px rgba(94, 234, 212, 0.3) inset;
            border-color: rgba(94, 234, 212, 0.3);
        }

        /* Modern header */
        .modern-header {
            background: rgba(10, 10, 10, 0.95);
            backdrop-filter: blur(20px);
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }

        /* Contact item animations */
        .contact-item {
            background: rgba(255, 255, 255, 0.03);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 20px;
            padding: 24px;
            transition: all 0.4s cubic-bezier(0.25, 0.46, 0.45, 0.94);
            position: relative;
            overflow: hidden;
        }

        .contact-item::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(135deg, rgba(94, 234, 212, 0.1), rgba(20, 184, 166, 0.05));
            opacity: 0;
            transition: opacity 0.3s ease;
            z-index: 1;
        }

        .contact-item:hover::before {
            opacity: 1;
        }

        .contact-item:hover {
            transform: translateY(-6px) scale(1.03);
            border-color: rgba(94, 234, 212, 0.4);
            box-shadow: 0 20px 40px rgba(94, 234, 212, 0.2);
        }

        .contact-item > * {
            position: relative;
            z-index: 2;
        }

        /* Social media buttons */
        .social-btn {
            width: 70px;
            height: 70px;
            border-radius: 22px;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.4s cubic-bezier(0.25, 0.46, 0.45, 0.94);
            position: relative;
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
        }

        .social-btn::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(45deg, transparent, rgba(255, 255, 255, 0.1), transparent);
            transform: translateX(-100%);
            transition: transform 0.6s ease;
        }

        .social-btn:hover::before {
            transform: translateX(100%);
        }

        .social-btn:hover {
            transform: translateY(-8px) rotate(5deg) scale(1.1);
        }

        .social-btn.facebook {
            background: linear-gradient(135deg, #1877f2 0%, #42a5f5 100%);
        }

        .social-btn.instagram {
            background: linear-gradient(135deg, #e4405f 0%, #ff7b00 50%, #ffdc00 100%);
        }

        .social-btn.twitter {
            background: linear-gradient(135deg, #1d9bf0 0%, #0284c7 100%);
        }

        /* Animated icons */
        .icon-bounce {
            animation: iconBounce 2s ease-in-out infinite;
        }

        @keyframes iconBounce {
            0%, 100% { transform: scale(1) rotate(0deg); }
            50% { transform: scale(1.1) rotate(5deg); }
        }

        /* Footer */
        .modern-footer {
            background: rgba(10, 10, 10, 0.95);
            backdrop-filter: blur(20px);
            border-top: 1px solid rgba(255, 255, 255, 0.1);
        }

        /* Glowing text effect */
        .glow-text {
            background: linear-gradient(135deg, #5eead4 0%, #14b8a6 50%, #0891b2 100%);
            -webkit-background-clip: text;
            background-clip: text;
            -webkit-text-fill-color: transparent;
            filter: drop-shadow(0 0 20px rgba(94, 234, 212, 0.5));
        }

        /* Pulse animation for contact links */
        .pulse-on-hover:hover {
            animation: pulse 1s ease-in-out;
        }

        @keyframes pulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.05); }
            100% { transform: scale(1); }
        }

        /* Custom scrollbar */
        ::-webkit-scrollbar {
            width: 8px;
        }

        ::-webkit-scrollbar-track {
            background: rgba(255, 255, 255, 0.1);
        }

        ::-webkit-scrollbar-thumb {
            background: linear-gradient(135deg, #5eead4, #14b8a6);
            border-radius: 10px;
        }

        ::-webkit-scrollbar-thumb:hover {
            background: linear-gradient(135deg, #14b8a6, #0891b2);
        }

        /* Responsive adjustments */
        @media (max-width: 768px) {
            .glass-card {
                margin: 20px;
                padding: 32px 24px;
            }
            
            .social-btn {
                width: 60px;
                height: 60px;
            }
            
            .contact-item {
                padding: 20px;
            }
        }
    </style>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        jakarta: ['Plus Jakarta Sans', 'sans-serif'],
                    },
                    colors: {
                        primary: '#5eead4',
                        'primary-dark': '#14b8a6',
                        secondary: '#0891b2',
                        accent: '#f59e0b',
                        dark: '#0a0a0a',
                        'dark-lighter': '#1a1a2e',
                    }
                }
            }
        }
    </script>
</head>
<body class="font-jakarta">
    <div class="bg-animated"></div>
    
    <div class="particle"></div>
    <div class="particle"></div>
    <div class="particle"></div>
    <div class="particle"></div>
    <div class="particle"></div>

    <div class="min-h-screen flex items-center justify-center px-6 main-container-spacing">
        <div class="glass-card w-full max-w-2xl p-10 relative z-10">
            <div class="flex justify-center mb-8">
                <div class="w-24 h-24 bg-gradient-to-r from-primary via-primary-dark to-secondary rounded-3xl flex items-center justify-center shadow-2xl icon-bounce">
                    <i class="fas fa-envelope-open-text text-dark text-3xl"></i>
                </div>
            </div>

            <div class="text-center mb-12">
                <h2 class="text-4xl font-bold mb-4 glow-text">
                    Get in Touch
                </h2>
                <p class="text-gray-300 text-lg font-medium leading-relaxed">
                    We're here to help! Connect with Rukundo Ishimwe Francois through any of the channels below
                </p>
            </div>

            <div class="contact-item mb-8">
                <div class="flex items-center justify-center space-x-4 mb-6">
                    <div class="w-16 h-16 bg-gradient-to-r from-primary to-primary-dark rounded-2xl flex items-center justify-center shadow-lg">
                        <i class="fas fa-user-circle text-dark text-2xl"></i>
                    </div>
                    <div>
                        <h3 class="text-2xl font-bold text-white">Rukundo Ishimwe Francois</h3>
                        <p class="text-gray-400 font-medium">Support Specialist</p>
                    </div>
                </div>
            </div>

            <div class="space-y-4 mb-8">
                <div class="contact-item pulse-on-hover">
                    <div class="flex items-center space-x-4">
                        <div class="w-14 h-14 bg-gradient-to-r from-blue-500 to-blue-600 rounded-2xl flex items-center justify-center shadow-lg">
                            <i class="fas fa-phone-alt text-white text-xl"></i>
                        </div>
                        <div class="flex-1">
                            <h4 class="text-lg font-bold text-white mb-1">Phone & SMS</h4>
                            <a href="tel:+250783287066" class="text-primary hover:text-primary-dark font-semibold text-lg transition-all duration-300 hover:scale-105 inline-block">
                                +250 790 023 150
                            </a>
                        </div>
                        <i class="fas fa-external-link-alt text-gray-400 text-sm"></i>
                    </div>
                </div>

                <div class="contact-item pulse-on-hover">
                    <div class="flex items-center space-x-4">
                        <div class="w-14 h-14 bg-gradient-to-r from-green-500 to-green-600 rounded-2xl flex items-center justify-center shadow-lg">
                            <i class="fab fa-whatsapp text-white text-xl"></i>
                        </div>
                        <div class="flex-1">
                            <h4 class="text-lg font-bold text-white mb-1">WhatsApp (MTN)</h4>
                            <a href="https://wa.me/250790023150" target="_blank" class="text-primary hover:text-primary-dark font-semibold text-lg transition-all duration-300 hover:scale-105 inline-block">
                                +250 790 023 150
                            </a>
                        </div>
                        <i class="fas fa-external-link-alt text-gray-400 text-sm"></i>
                    </div>
                </div>

                <div class="contact-item pulse-on-hover">
                    <div class="flex items-center space-x-4">
                        <div class="w-14 h-14 bg-gradient-to-r from-purple-500 to-purple-600 rounded-2xl flex items-center justify-center shadow-lg">
                            <i class="fas fa-mobile-alt text-white text-xl"></i>
                        </div>
                        <div class="flex-1">
                            <h4 class="text-lg font-bold text-white mb-1">Alternative Line</h4>
                            <a href="tel:+250724793851" class="text-primary hover:text-primary-dark font-semibold text-lg transition-all duration-300 hover:scale-105 inline-block">
                                +250 724 793 851
                            </a>
                        </div>
                        <i class="fas fa-external-link-alt text-gray-400 text-sm"></i>
                    </div>
                </div>
            </div>

            <div class="pt-8 border-t border-gray-700/50">
                <h3 class="text-2xl font-bold text-center mb-8 glow-text">
                    Connect on Social Media
                </h3>
                <div class="flex justify-center space-x-8">
                    <a href="https://www.facebook.com/Ericanoartist/" target="_blank" class="social-btn facebook group">
                        <i class="fab fa-facebook-f text-white text-2xl transition-transform duration-300 group-hover:scale-110"></i>
                    </a>
                    <a href="https://www.instagram.com/ericano_artist/" target="_blank" class="social-btn instagram group">
                        <i class="fab fa-instagram text-white text-2xl transition-transform duration-300 group-hover:scale-110"></i>
                    </a>
                    <a href="https://x.com/Ericano_artist" target="_blank" class="social-btn twitter group">
                        <i class="fab fa-x-twitter text-white text-2xl transition-transform duration-300 group-hover:scale-110"></i>
                    </a>
                </div>
            </div>

            <div class="mt-10 pt-8 border-t border-gray-700/50 text-center">
                <div class="inline-flex items-center space-x-3 bg-gradient-to-r from-primary/20 to-secondary/20 px-6 py-3 rounded-2xl border border-primary/30">
                    <i class="fas fa-clock text-primary text-lg"></i>
                    <span class="text-gray-300 font-medium">Available 24/7 for urgent support</span>
                </div>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Create additional floating particles dynamically
            for (let i = 6; i <= 15; i++) {
                const particle = document.createElement('div');
                particle.className = 'particle';
                particle.style.left = Math.random() * 100 + '%';
                particle.style.top = Math.random() * 100 + '%';
                particle.style.width = (Math.random() * 4 + 3) + 'px';
                particle.style.height = particle.style.width;
                particle.style.animationDelay = Math.random() * 8 + 's';
                particle.style.animationDuration = (Math.random() * 4 + 6) + 's';
                
                const colors = [
                    'rgba(94, 234, 212, 0.6)',
                    'rgba(56, 189, 248, 0.5)',
                    'rgba(245, 158, 11, 0.4)',
                    'rgba(168, 85, 247, 0.5)',
                    'rgba(34, 197, 94, 0.4)'
                ];
                particle.style.background = colors[Math.floor(Math.random() * colors.length)];
                document.body.appendChild(particle);
            }

            // Add stagger animation to contact items
            const contactItems = document.querySelectorAll('.contact-item');
            contactItems.forEach((item, index) => {
                item.style.animationDelay = (index * 0.2) + 's';
                item.style.animation = 'fadeInUp 0.8s ease-out forwards';
                item.style.opacity = '0';
                item.style.transform = 'translateY(30px)';
            });

            // Add click ripple effect
            document.querySelectorAll('.contact-item, .social-btn').forEach(element => {
                element.addEventListener('click', function(e) {
                    const ripple = document.createElement('div');
                    const rect = this.getBoundingClientRect();
                    const size = Math.max(rect.width, rect.height);
                    const x = e.clientX - rect.left - size / 2;
                    const y = e.clientY - rect.top - size / 2;
                    
                    ripple.style.width = ripple.style.height = size + 'px';
                    ripple.style.left = x + 'px';
                    ripple.style.top = y + 'px';
                    ripple.className = 'absolute rounded-full bg-white/20 pointer-events-none animate-ping';
                    
                    this.appendChild(ripple);
                    setTimeout(() => ripple.remove(), 600);
                });
            });
        });

        // CSS animation for fade in up
        const style = document.createElement('style');
        style.textContent = `
            @keyframes fadeInUp {
                to {
                    opacity: 1;
                    transform: translateY(0);
                }
            }
        `;
        document.head.appendChild(style);
    </script>
</body>
</html>