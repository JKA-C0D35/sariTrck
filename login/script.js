
// // SHOW CREATE ACCOUNT

// function showCreate() {
//     document.getElementById("loginBox").style.display = "none";
//     document.getElementById("createBox").style.display = "block";

//     document.getElementById("createError").style.display = "none";
// }

// // SHOW LOGIN

// function showLogin() {
//     document.getElementById("createBox").style.display = "none";
//     document.getElementById("loginBox").style.display = "block";

//     document.getElementById("loginError").style.display = "none";
// }

// // CREATE ACCOUNT

// function createAccount() {

//     let u = document.getElementById("newUser").value.trim();
//     let p = document.getElementById("newPass").value;
//     let p1 = document.getElementById("confirmPass").value;

//     let error = document.getElementById("createError");

//     if (!u || !p || !p1) {
//         error.textContent = "Please fill in all fields!";
    //     error.style.display = "block";
    //     return;
    // }

    // if (p !== p1) {
    //     error.textContent = "Passwords do not match!";
    //     error.style.display = "block";
    //     return;
    // }

    // let users = JSON.parse(localStorage.getItem("users") || "{}");

    // if (users[u]) {
    //     error.textContent = "Username already exists!";
    //     error.style.display = "block";
    //     return;
    // }

    // users[u] = p;

    // localStorage.setItem("users", JSON.stringify(users));

    // alert("Account successfully created!");

    // document.getElementById("newUser").value = "";
    // document.getElementById("newPass").value = "";
    // document.getElementById("confirmPass").value = "";

//     error.style.display = "none";

//     showLogin();
// }

const params = new URLSearchParams(window.location.search);

if (params.get("error") === "1") {
    document.getElementById("loginError").style.display = "block";
}