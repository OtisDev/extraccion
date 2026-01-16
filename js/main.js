let butonExtraer = document.getElementsByClassName("extraer");
for (let i = 0; i < butonExtraer.length; i++) {
  butonExtraer[i].addEventListener("click", function (e) {
    e.preventDefault();
    console.log("Botón Extraer clickeado");
    let tabla = this.getAttribute("tabla");
    console.log("Tabla a extraer: " + tabla);
    extraerDatos(tabla, this);
  });
}

let botonGenerar = document.getElementsByClassName("generar_script");
for (let i = 0; i < botonGenerar.length; i++) {
  botonGenerar[i].addEventListener("click", function (e) {
    e.preventDefault();
    console.log("Botón Generar Script clickeado");
    let tabla = this.getAttribute("tabla");
    console.log("Tabla para generar script: " + tabla);
    extraerDatos(tabla, this, "generar");
  });
}

async function extraerDatos(tabla, button, action = "extraer") {
 
  try {
    // const response = await fetch("procesar.php?tabla=" + encodeURIComponent(tabla), {
    //   method: "GET",
    //   //body: "tabla=" + encodeURIComponent(tabla),
    // });
    // const result = await response.json();
    // console.log("Respuesta del servidor: " + result.message);
    // if (result.success) {
    //   alert("Extracción completada para la tabla: " + tabla);
    // } else {
    //   alert(
    //     "Error en la extracción para la tabla: " + tabla + ". " + result.message
    //   );
    // }

    //window.location.href = "procesar.php?tabla=" + encodeURIComponent(tabla);

    let anchor = document.createElement("a");
    let ruta = action == "extraer" ? "procesar.php" : "generar_script.php";

    anchor.href = ruta + "?tabla=" + encodeURIComponent(tabla);
    anchor.target = "_blank";
    anchor.click();

    
  } catch (error) {
    alert("Error en la solicitud: " + error.message);
    
  }
}
