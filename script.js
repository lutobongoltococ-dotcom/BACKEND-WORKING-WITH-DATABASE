function checkStatus(){
  const el = document.getElementById("result");
  el.innerText = "Checking…";
  // simple demo check
  setTimeout(()=> {
    el.innerText = "All systems nominal";
  }, 700);
}

function login(){
  const username = document.getElementById("username").value.trim();
  const password = document.getElementById("password").value;
  const msg = document.getElementById("msg");
  msg.innerText = "";

  if(!username || !password){
    msg.innerText = "Please enter username and password.";
    return;
  }

  fetch("/login", {
    method: "POST",
    headers: { "Content-Type":"application/json" },
    body: JSON.stringify({ username, password })
  }).then(r=>r.json())
    .then(data=>{
      if(data.success){
        window.location.href = "dashboard.html";
      } else {
        msg.innerText = "Invalid username or password.";
      }
    })
    .catch(err=>{
      msg.innerText = "Network error. Try again.";
    });
}

function toggleDropdown() {
  const dropdown = document.querySelector('.dropdown-content');
  dropdown.style.display = dropdown.style.display === 'block' ? 'none' : 'block';
}

// Close the dropdown if the user clicks outside of it
window.onclick = function(event) {
  if (!event.target.matches('.dropdown-btn')) {
    const dropdowns = document.getElementsByClassName("dropdown-content");
    for (let i = 0; i < dropdowns.length; i++) {
      const openDropdown = dropdowns[i];
      if (openDropdown.style.display === 'block') {
        openDropdown.style.display = 'none';
      }
    }
  }
}
