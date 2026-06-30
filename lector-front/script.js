const fileInput = document.querySelector("#receipt-file");
const uploadTitle = document.querySelector(".upload-title");

fileInput.addEventListener("change", () => {
  const file = fileInput.files[0];

  if (!file) {
    uploadTitle.textContent = "Escanear comprobante";
    return;
  }

  uploadTitle.textContent = file.name;
});
