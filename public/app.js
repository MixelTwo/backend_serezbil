const config = JSON.parse(document.querySelector("#app-config").textContent);
const csrfToken = document.querySelector('meta[name="csrf-token"]').content;

const curPage = config.page
const curUser = config.user
const curParams = config.params

console.log(curPage, curUser, curParams);