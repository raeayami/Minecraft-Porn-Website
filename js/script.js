// script.js
document.addEventListener("DOMContentLoaded", () => {
  fetch("../html/navbar.html")
    .then(response => response.text())
    .then(data => {
      document.getElementById("navbar-container").innerHTML = data;

      // Highlight the link matching the current page
      const currentPage = window.location.pathname.split("/").pop() || "../html/index.html";
      const navLinks = document.querySelectorAll(".nav-links a");

      navLinks.forEach(link => {
        if (link.getAttribute("href") === currentPage) {
          link.classList.add("active");
        }
      });
    
    })
    .catch(error => console.error("Error loading navbar:", error));
});