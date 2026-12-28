
"use strict";

// =====================================================
// 1. MOBILE NAVIGATION
// =====================================================

const menuToggle = document.getElementById("menuToggle");
const navLinks = document.getElementById("navLinks");

const MOBILE_BREAKPOINT = 900;

function closeMobileMenu() {
    if (!menuToggle || !navLinks) return;

    navLinks.classList.remove("active");

    menuToggle.setAttribute("aria-expanded", "false");
    menuToggle.setAttribute("aria-label", "Open navigation menu");

    menuToggle.textContent = "☰";
}

if (menuToggle && navLinks) {

    menuToggle.addEventListener("click", function () {

        const isOpen = navLinks.classList.toggle("active");

        menuToggle.setAttribute("aria-expanded", String(isOpen));

        menuToggle.setAttribute(
            "aria-label",
            isOpen ? "Close navigation menu" : "Open navigation menu"
        );

        menuToggle.textContent = isOpen ? "✕" : "☰";

    });

    // Close menu after clicking a navigation link.
    navLinks.querySelectorAll("a").forEach(function (link) {

        link.addEventListener("click", closeMobileMenu);

    });

    // Close menu when clicking outside.
    document.addEventListener("click", function (event) {

        const clickedInsideMenu = navLinks.contains(event.target);
        const clickedToggle = menuToggle.contains(event.target);

        if (!clickedInsideMenu && !clickedToggle) {
            closeMobileMenu();
        }

    });

    // Match the CSS mobile breakpoint.
    window.addEventListener("resize", function () {

        if (window.innerWidth > MOBILE_BREAKPOINT) {
            closeMobileMenu();
        }

    });

}


// =====================================================
// 2. DARK / LIGHT THEME
// =====================================================

// Supports:
// body.dark-mode
// body.light-mode
// html[data-theme="dark"]
// html[data-theme="light"]
//
// Optional button:
// id="themeToggle"

const themeToggle = document.getElementById("themeToggle");

const rootElement = document.documentElement;
const bodyElement = document.body;

function applyTheme(theme) {

    const selectedTheme = theme === "light" ? "light" : "dark";

    // Apply theme to HTML.
    rootElement.setAttribute("data-theme", selectedTheme);

    // Apply theme classes to BODY.
    bodyElement.classList.remove("dark-mode", "light-mode");
    bodyElement.classList.add(selectedTheme + "-mode");

    // Update optional theme button.
    if (themeToggle) {

        const isLight = selectedTheme === "light";

        themeToggle.textContent = isLight ? "☀️" : "🌙";

        themeToggle.setAttribute(
            "aria-label",
            isLight ? "Switch to dark mode" : "Switch to light mode"
        );

        themeToggle.setAttribute(
            "aria-pressed",
            String(isLight)
        );

    }

}

// Load saved theme.
// Dark mode is the default.
let savedTheme = "dark";

try {

    const storedTheme = localStorage.getItem("portfolio-theme");

    if (storedTheme === "light" || storedTheme === "dark") {
        savedTheme = storedTheme;
    }

} catch (error) {

    console.warn("Theme preference could not be loaded.");

}

applyTheme(savedTheme);

// Toggle between dark and light modes.
if (themeToggle) {

    themeToggle.addEventListener("click", function () {

        const currentTheme = rootElement.getAttribute("data-theme");

        const newTheme = currentTheme === "dark" ? "light" : "dark";

        applyTheme(newTheme);

        try {

            localStorage.setItem("portfolio-theme", newTheme);

        } catch (error) {

            console.warn("Theme preference could not be saved.");

        }

    });

}


// =====================================================
// 3. TYPING ANIMATION
// =====================================================

const typingText = document.getElementById("typingText");

if (typingText) {

    const titles = [
        "IT Professional",
        "Web Developer",
        "IT Support Specialist",
        "Computer Networking Enthusiast",
        "IT Teacher"
    ];

    let titleIndex = 0;
    let characterIndex = 0;
    let deleting = false;

    function typeEffect() {

        const currentTitle = titles[titleIndex];

        if (deleting) {
            characterIndex--;
        } else {
            characterIndex++;
        }

        typingText.textContent = currentTitle.substring(
            0,
            characterIndex
        );

        let delay = deleting ? 45 : 85;

        // Pause after completing a title.
        if (!deleting && characterIndex === currentTitle.length) {

            deleting = true;
            delay = 1600;

        }

        // Move to the next title.
        else if (deleting && characterIndex === 0) {

            deleting = false;

            titleIndex = (titleIndex + 1) % titles.length;

            delay = 400;

        }

        setTimeout(typeEffect, delay);

    }

    typingText.textContent = "";
    typeEffect();

}


// =====================================================
// 4. AUTOMATIC FOOTER YEAR
// =====================================================

const yearElement = document.getElementById("year");

if (yearElement) {

    yearElement.textContent = new Date().getFullYear();

}


// =====================================================
// 5. CONTACT FORM
// =====================================================

const contactForm = document.getElementById("contactForm");
const sendButton = document.getElementById("sendButton");
const formMessage = document.getElementById("formMessage");

if (contactForm) {

    contactForm.addEventListener("submit", function (event) {

        // Allow normal submission to contact.php.
        // PHP handles server-side validation and storage.

        if (!contactForm.checkValidity()) {

            event.preventDefault();

            contactForm.reportValidity();

            return;

        }

        // Prevent accidental repeated submissions.
        if (sendButton) {

            sendButton.disabled = true;
            sendButton.textContent = "Sending...";

        }

        if (formMessage) {

            formMessage.textContent = "Submitting your message...";

        }

    });

}


// =====================================================
// 6. RESTORE CONTACT BUTTON STATE
// =====================================================

window.addEventListener("pageshow", function () {

    if (sendButton) {

        sendButton.disabled = false;
        sendButton.textContent = "Send Message";

    }

});


// =====================================================
// 7. SMOOTH NAVIGATION
// =====================================================

document.querySelectorAll('a[href^="#"]').forEach(function (link) {

    link.addEventListener("click", function (event) {

        const targetId = link.getAttribute("href");

        if (!targetId || targetId === "#") {
            return;
        }

        let targetElement;

        try {

            targetElement = document.querySelector(targetId);

        } catch (error) {

            return;

        }

        if (targetElement) {

            event.preventDefault();

            targetElement.scrollIntoView({
                behavior: "smooth",
                block: "start"
            });

            // Update URL without reloading the page.
            history.replaceState(null, "", targetId);

        }

    });

});


// =====================================================
// 8. ACTIVE NAVIGATION STATE
// =====================================================

const sections = document.querySelectorAll("main section[id]");

const navigationLinks = document.querySelectorAll(
    '.nav-links a[href^="#"]'
);

if ("IntersectionObserver" in window && sections.length > 0) {

    const sectionObserver = new IntersectionObserver(

        function (entries) {

            entries.forEach(function (entry) {

                if (!entry.isIntersecting) return;

                const activeId = entry.target.getAttribute("id");

                navigationLinks.forEach(function (link) {

                    const linkTarget = link.getAttribute("href");

                    link.classList.toggle(
                        "active",
                        linkTarget === "#" + activeId
                    );

                });

            });

        },

        {
            root: null,
            rootMargin: "-30% 0px -60% 0px",
            threshold: 0
        }

    );

    sections.forEach(function (section) {

        sectionObserver.observe(section);

    });

}


// =====================================================
// 9. IMAGE LOADING FALLBACK
// =====================================================

document.querySelectorAll("img").forEach(function (image) {

    image.addEventListener("error", function () {

        image.classList.add("image-not-found");

    });

});


// =====================================================
// 10. CONSOLE MESSAGE
// =====================================================

console.log(
    "%cWelcome to my portfolio!",
    "color: #38bdf8; font-size: 18px; font-weight: bold;"
);

console.log(
    "Portfolio JavaScript loaded successfully."
);
