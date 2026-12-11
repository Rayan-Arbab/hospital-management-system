// =====================================================
// GreenCare Hospital Management System - JavaScript
// Simple Vanilla JS for UI interactions
// =====================================================

document.addEventListener("DOMContentLoaded", function () {
    // 1. Mobile Sidebar Toggle
    var menuToggle = document.getElementById("menuToggle");
    var sidebar = document.getElementById("sidebar");
    var sidebarOverlay = document.getElementById("sidebarOverlay");

    if (menuToggle && sidebar && sidebarOverlay) {
        menuToggle.addEventListener("click", function () {
            sidebar.classList.toggle("open");
            sidebarOverlay.classList.toggle("active");
        });

        sidebarOverlay.addEventListener("click", function () {
            sidebar.classList.remove("open");
            sidebarOverlay.classList.remove("active");
        });
    }

    // 2. Password Visibility Toggle on Login Page
    var togglePasswordBtn = document.getElementById("togglePasswordBtn");
    var passwordInput = document.getElementById("password");

    if (togglePasswordBtn && passwordInput) {
        togglePasswordBtn.addEventListener("click", function () {
            if (passwordInput.type === "password") {
                passwordInput.type = "text";
                togglePasswordBtn.textContent = "Hide";
            } else {
                passwordInput.type = "password";
                togglePasswordBtn.textContent = "Show";
            }
        });
    }

    // 3. Delete Confirmation Prompt
    var deleteLinks = document.querySelectorAll(".confirm-delete");
    for (var i = 0; i < deleteLinks.length; i++) {
        deleteLinks[i].addEventListener("click", function (event) {
            var itemName = this.getAttribute("data-item") || "record";
            var confirmed = confirm("Are you sure you want to delete this " + itemName + "? This action cannot be undone.");
            if (!confirmed) {
                event.preventDefault();
            }
        });
    }

    // 4. Auto-hide Flash Alert after 5 seconds
    var flashAlert = document.getElementById("flashAlert");
    if (flashAlert) {
        setTimeout(function () {
            flashAlert.style.transition = "opacity 0.4s ease";
            flashAlert.style.opacity = "0";
            setTimeout(function () {
                if (flashAlert.parentNode) {
                    flashAlert.parentNode.removeChild(flashAlert);
                }
            }, 400);
        }, 5000);
    }

    // 5. Scroll smoothly to form card when editing a record
    if (window.location.search.indexOf("edit_id=") !== -1) {
        var formCard = document.getElementById("formCard");
        if (formCard) {
            formCard.scrollIntoView({ behavior: "smooth", block: "start" });
        }
    }
});
