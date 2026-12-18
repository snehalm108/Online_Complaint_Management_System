
const API = "api.php";

// API request function
async function request(action, method = "GET", data = null) {

    let options = {
        method: method,
        headers: {
            "Content-Type": "application/json"
        }
    };

    if (data) {
        options.body = JSON.stringify(data);
    }

    let response = await fetch(API + "?action=" + action, options);
    let result = await response.json();

    if (!response.ok) {
        throw new Error(result.message || "Something went wrong");
    }

    return result;
}

// Show registration
function showRegister() {
    document.getElementById("registerBox").classList.remove("hidden");
    document.getElementById("loginBox").classList.add("hidden");
}

// Show login
function showLogin() {
    document.getElementById("loginBox").classList.remove("hidden");
    document.getElementById("registerBox").classList.add("hidden");
}

// Show message
function message(text) {
    document.getElementById("message").textContent = text;
}

// Registration
async function register() {
    try {
        let result = await request("register", "POST", {
            name: document.getElementById("regName").value,
            email: document.getElementById("regEmail").value,
            password: document.getElementById("regPass").value
        });

        message(result.message);
        showLogin();

    } catch (error) {
        message(error.message);
    }
}

// Login
async function login() {
    try {
        let result = await request("login", "POST", {
            email: document.getElementById("loginEmail").value,
            password: document.getElementById("loginPass").value
        });

        message(result.message);
        openDashboard(result.role);

    } catch (error) {
        message(error.message);
    }
}

// Open dashboard
function openDashboard(role) {

    document.getElementById("registerBox").classList.add("hidden");
    document.getElementById("loginBox").classList.add("hidden");

    if (role === "admin") {
        document.getElementById("adminPanel").classList.remove("hidden");
        loadAllComplaints();
    } else {
        document.getElementById("userPanel").classList.remove("hidden");
        loadMyComplaints();
    }
}

// Submit complaint
async function submitComplaint() {
    try {
        let result = await request("submit", "POST", {
            category: document.getElementById("category").value,
            description: document.getElementById("description").value
        });

        message("Your Complaint ID is: " + result.complaint_id);

        document.getElementById("category").value = "";
        document.getElementById("description").value = "";

        loadMyComplaints();

    } catch (error) {
        message(error.message);
    }
}

// Load user's complaints
async function loadMyComplaints() {
    try {
        let complaints = await request("mycomplaints");
        let list = document.getElementById("myList");

        list.innerHTML = "";

        complaints.forEach(c => {

            let div = document.createElement("div");
            div.className = "complaint";

            let title = document.createElement("h3");
            title.textContent = c.complaint_code;

            let details = document.createElement("p");
            details.textContent =
                "Category: " + c.category +
                " | Description: " + c.description;

            let status = document.createElement("p");
            status.textContent = "Status: " + c.status;

            div.append(title, details, status);
            list.appendChild(div);
        });

    } catch (error) {
        message(error.message);
    }
}

// Admin: Load all complaints
async function loadAllComplaints() {
    try {
        let complaints = await request("all");
        let list = document.getElementById("adminList");

        list.innerHTML = "";

        complaints.forEach(c => {

            let div = document.createElement("div");
            div.className = "complaint";

            let details = document.createElement("p");
            details.textContent =
                c.complaint_code + " | " + c.name +
                " | " + c.category + " | " + c.description;

            let select = document.createElement("select");

            ["Pending", "In Progress", "Resolved"].forEach(status => {
                let option = document.createElement("option");
                option.value = status;
                option.textContent = status;
                select.appendChild(option);
            });

            select.value = c.status;

            let button = document.createElement("button");
            button.textContent = "Update Status";

            button.onclick = async function() {
                try {
                    let result = await request("update", "PUT", {
                        id: c.id,
                        status: select.value
                    });

                    message(result.message);
                    loadAllComplaints();

                } catch (error) {
                    message(error.message);
                }
            };

            div.append(details, select, button);
            list.appendChild(div);
        });

    } catch (error) {
        message(error.message);
    }
}

// Logout
async function logout() {
    try {
        await request("logout", "POST");

        document.getElementById("userPanel").classList.add("hidden");
        document.getElementById("adminPanel").classList.add("hidden");

        showLogin();
        message("Logged out successfully");

    } catch (error) {
        message(error.message);
    }
}

// Check existing login after refreshing
async function checkUser() {
    try {
        let user = await request("me");
        openDashboard(user.role);
    } catch (error) {
        showLogin();
    }
}

checkUser();
