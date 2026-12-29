/* =====================================
   BIOTECH MONITOR
   Frontend interactions
===================================== */

// SYSTEM CLOCK

function updateClock() {

    const now = new Date();

    const dateElement = document.getElementById("currentDate");
    const timeElement = document.getElementById("currentTime");

    if (!dateElement || !timeElement) return;

    dateElement.textContent = now.toLocaleDateString("it-IT", {
        day: "2-digit",
        month: "long",
        year: "numeric"
    });

    timeElement.textContent = now.toLocaleTimeString("it-IT");
}

updateClock();

setInterval(updateClock, 1000);


// EQUIPMENT SEARCH AND FILTER

const searchInput = document.getElementById("equipmentSearch");

const filterButtons = document.querySelectorAll(".filter-btn");

const equipmentRows = document.querySelectorAll("#equipmentTable tr");

const emptyMessage = document.getElementById("emptyMessage");

let currentFilter = "all";

if (searchInput && emptyMessage) {

    function filterEquipment() {

        const searchTerm = searchInput.value.toLowerCase();

        let visibleRows = 0;

        equipmentRows.forEach(row => {

            const equipmentText = row.textContent.toLowerCase();

            const equipmentStatus = row.dataset.status;

            const matchesSearch = equipmentText.includes(searchTerm);

            const matchesFilter =
                currentFilter === "all" ||
                equipmentStatus === currentFilter;

            const visible = matchesSearch && matchesFilter;

            row.style.display = visible ? "" : "none";

            if (visible) {
                visibleRows++;
            }

        });

        emptyMessage.hidden = visibleRows !== 0;
    }


    searchInput.addEventListener("input", filterEquipment);


    filterButtons.forEach(button => {

        button.addEventListener("click", () => {

            filterButtons.forEach(btn => {
                btn.classList.remove("active");
            });

            button.classList.add("active");

            currentFilter = button.dataset.filter;

            filterEquipment();

        });

    });

}


// MOBILE SIDEBAR

const menuToggle = document.getElementById("menuToggle");

const sidebar = document.getElementById("sidebar");

if (menuToggle && sidebar) {
    menuToggle.addEventListener("click", () => {
        sidebar.classList.toggle("open");
    });
}


// CLOSE SIDEBAR AFTER NAVIGATION

if (sidebar) {
    document.querySelectorAll(".nav-item").forEach(link => {
        link.addEventListener("click", () => {
            sidebar.classList.remove("open");
        });
    });
}

console.log("BioTech Monitor initialized successfully.");