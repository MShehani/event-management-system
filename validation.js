function validateForm() {
  const name = document.forms[0]["name"].value;
  const date = document.forms[0]["date"].value;
  const time = document.forms[0]["time"].value;
  const venue = document.forms[0]["venue"].value;

  if (!name || !date || !time || !venue) {
    alert("Please fill all required fields!");
    return false;
  }
  return true;
}
