document.addEventListener("DOMContentLoaded", () => {
  // --- Cotizador rápido ---
  const selectProducto = document.getElementById("producto");
  const inputCantidad = document.getElementById("cantidad");
  const resultado = document.getElementById("resultado");
  const aviso = document.getElementById("mensaje-promocion");
  const verPromo = document.getElementById("boton-promocion");
  const calcular = document.getElementById("calcular");
  const limpiar = document.getElementById("limpiar");

  if (verPromo && aviso) {
    verPromo.addEventListener("click", () => {
      aviso.textContent = "10% de descuento desde $500 MXN.";
    });
  }

  function cotizar() {
    if (!selectProducto || !inputCantidad || !resultado) return;
    const precio = Number(selectProducto.value);
    const unidades = Number(inputCantidad.value);

    if (selectProducto.value === "") {
      resultado.textContent = "Selecciona un producto.";
      return;
    }
    if (!Number.isInteger(unidades) || unidades < 1 || unidades > 20) {
      resultado.textContent = "Escribe un entero entre 1 y 20.";
      return;
    }

    const subtotal = precio * unidades;
    const descuento = subtotal >= 500 ? subtotal * 0.10 : 0;
    const total = subtotal - descuento;

    resultado.textContent =
      "Subtotal: $" + subtotal.toFixed(2) +
      " | Descuento: $" + descuento.toFixed(2) +
      " | Total: $" + total.toFixed(2) + " MXN";
  }

  if (calcular) {
    calcular.addEventListener("click", cotizar);
  }

  if (limpiar) {
    limpiar.addEventListener("click", () => {
      if (selectProducto) selectProducto.value = "";
      if (inputCantidad) inputCantidad.value = "";
      if (resultado) resultado.textContent = "";
      if (aviso) aviso.textContent = "";
      if (selectProducto) selectProducto.focus();
    });
  }

  // --- Carrito / Lista de compra ---
  const productosCompra = [
    // Cell Phone (#phone)
    { precio: 47999, cantidadId: "cantidad-phone-1", subtotalId: "subtotal-phone-1" },
    { precio: 44999, cantidadId: "cantidad-phone-2", subtotalId: "subtotal-phone-2" },
    { precio: 45000, cantidadId: "cantidad-phone-3", subtotalId: "subtotal-phone-3" },
    { precio: 32000, cantidadId: "cantidad-phone-4", subtotalId: "subtotal-phone-4" },
    { precio: 32999, cantidadId: "cantidad-phone-5", subtotalId: "subtotal-phone-5" },
    { precio: 32999, cantidadId: "cantidad-phone-6", subtotalId: "subtotal-phone-6" },
    // Tablet (#tablet)
    { precio: 10999, cantidadId: "cantidad-tab-1", subtotalId: "subtotal-tab-1" },
    { precio: 18799, cantidadId: "cantidad-tab-2", subtotalId: "subtotal-tab-2" },
    { precio: 10599, cantidadId: "cantidad-tab-3", subtotalId: "subtotal-tab-3" },
    { precio: 3999,  cantidadId: "cantidad-tab-4", subtotalId: "subtotal-tab-4" },
    { precio: 3999,  cantidadId: "cantidad-tab-5", subtotalId: "subtotal-tab-5" },
    { precio: 5800,  cantidadId: "cantidad-tab-6", subtotalId: "subtotal-tab-6" },
    // Laptop (#laptop)
    { precio: 9999,  cantidadId: "cantidad-lap-1", subtotalId: "subtotal-lap-1" },
    { precio: 16499, cantidadId: "cantidad-lap-2", subtotalId: "subtotal-lap-2" },
    { precio: 24999, cantidadId: "cantidad-lap-3", subtotalId: "subtotal-lap-3" },
    { precio: 17999, cantidadId: "cantidad-lap-4", subtotalId: "subtotal-lap-4" },
    { precio: 22999, cantidadId: "cantidad-lap-5", subtotalId: "subtotal-lap-5" },
    { precio: 22999, cantidadId: "cantidad-lap-6", subtotalId: "subtotal-lap-6" },
    // Otros (#otros)
    { precio: 8999,  cantidadId: "cantidad-otr-1", subtotalId: "subtotal-otr-1" },
    { precio: 5499,  cantidadId: "cantidad-otr-2", subtotalId: "subtotal-otr-2" },
    { precio: 4299,  cantidadId: "cantidad-otr-3", subtotalId: "subtotal-otr-3" },
    { precio: 1199,  cantidadId: "cantidad-otr-4", subtotalId: "subtotal-otr-4" },
    { precio: 899,   cantidadId: "cantidad-otr-5", subtotalId: "subtotal-otr-5" },
    { precio: 1599,  cantidadId: "cantidad-otr-6", subtotalId: "subtotal-otr-6" }
  ];

  function claveCantidad(item) {
    return "ipoint-store:" + location.pathname + ":" + item.cantidadId;
  }

  function calcularCompra({ mostrarAlerta = true } = {}) {
    let total = 0;

    for (const item of productosCompra) {
      const campo = document.getElementById(item.cantidadId);
      if (!campo) continue;

      const valorTexto = campo.value.trim();
      const cantidad = Number(valorTexto);

      if (valorTexto === "" || !Number.isInteger(cantidad) || cantidad < 0) {
        if (mostrarAlerta) {
          alert("Escribe cantidades enteras iguales o mayores que cero.");
          campo.focus();
        }
        return null;
      }

      const subtotal = item.precio * cantidad;
      const elementoSubtotal = document.getElementById(item.subtotalId);
      if (elementoSubtotal) {
        elementoSubtotal.textContent = subtotal.toFixed(2);
      }
      total += subtotal;
    }

    return total;
  }

  function actualizarResumenCompra({ mostrarAlerta = true } = {}) {
    const importe = calcularCompra({ mostrarAlerta });
    if (importe === null) return;

    const descuento = importe >= 300 ? importe * 0.10 : 0;
    const totalPagar = importe - descuento;

    const elImporte = document.getElementById("importe-compra");
    const elDescuento = document.getElementById("descuento-compra");
    const elTotal = document.getElementById("total-final");

    if (elImporte) elImporte.textContent = importe.toFixed(2);
    if (elDescuento) elDescuento.textContent = descuento.toFixed(2);
    if (elTotal) elTotal.textContent = totalPagar.toFixed(2);
  }

  function activarGuardadoPedido() {
    for (const item of productosCompra) {
      const campo = document.getElementById(item.cantidadId);
      if (!campo) continue;
      campo.addEventListener("input", () => {
        localStorage.setItem(claveCantidad(item), campo.value);
      });
    }
  }

  function recuperarPedido() {
    for (const item of productosCompra) {
      const campo = document.getElementById(item.cantidadId);
      if (!campo) continue;
      const guardada = localStorage.getItem(claveCantidad(item));
      campo.value = guardada ?? "0";
      if (campo.value.trim() === "" || !campo.validity.valid) {
        campo.value = "0";
      }
    }
    actualizarResumenCompra({ mostrarAlerta: false });
  }

  function vaciarPedido() {
    for (const item of productosCompra) {
      const campo = document.getElementById(item.cantidadId);
      localStorage.removeItem(claveCantidad(item));
      if (campo) {
        campo.value = "0";
      }
      const subtotal = document.getElementById(item.subtotalId);
      if (subtotal) {
        subtotal.textContent = "0.00";
      }
    }
    actualizarResumenCompra({ mostrarAlerta: false });
  }

  const botonCalcularPedido = document.getElementById("calcular-compra");
  const botonVaciarPedido = document.getElementById("vaciar-pedido");

  if (botonCalcularPedido) {
    botonCalcularPedido.addEventListener("click", () => {
      actualizarResumenCompra({ mostrarAlerta: true });
    });
  }

  if (botonVaciarPedido) {
    botonVaciarPedido.addEventListener("click", vaciarPedido);
  }

  activarGuardadoPedido();
  recuperarPedido();

  // --- Validación de formulario ---
  const formularioPedido = document.getElementById("form-confirmar");
  const mensajePedido = document.getElementById("mensaje-pedido");

  function mostrarMensajePedido(texto, estado) {
    if (mensajePedido) {
      mensajePedido.textContent = texto;
      mensajePedido.className = estado;
    }
  }

  if (formularioPedido) {
    formularioPedido.addEventListener("submit", (evento) => {
      const cliente = document.getElementById("cliente-pedido");
      const nombre = cliente ? cliente.value.trim() : "";
      const campoDireccion = document.getElementById("direccion-pedido");
      const direccion = campoDireccion ? campoDireccion.value.trim() : "";
      const fecha = document.getElementById("fecha-pedido")?.value || "";
      const horario = document.getElementById("horario-pedido")?.value || "";
      const campos = Array.from(document.querySelectorAll("[data-cantidad-pedido]"));

      if (!nombre) {
        evento.preventDefault();
        mostrarMensajePedido("Escribe tu nombre.", "pedido-error");
        cliente?.focus();
        return;
      }

      if (!direccion) {
        evento.preventDefault();
        mostrarMensajePedido("Escribe tu dirección de entrega.", "pedido-error");
        campoDireccion?.focus();
        return;
      }

      if (!fecha) {
        evento.preventDefault();
        mostrarMensajePedido("Selecciona una fecha de entrega.", "pedido-error");
        document.getElementById("fecha-pedido")?.focus();
        return;
      }

      if (!horario) {
        evento.preventDefault();
        mostrarMensajePedido("Selecciona un horario de entrega.", "pedido-error");
        document.getElementById("horario-pedido")?.focus();
        return;
      }

      const invalido = campos.find((campo) => !campo.validity.valid);
      if (invalido) {
        evento.preventDefault();
        mostrarMensajePedido("Revisa las cantidades.", "pedido-error");
        invalido.focus();
        return;
      }

      const elegidos = campos.filter((campo) => Number(campo.value) > 0);
      if (elegidos.length === 0) {
        evento.preventDefault();
        mostrarMensajePedido("Agrega al menos un producto.", "pedido-error");
        return;
      }
    });
  }
});
