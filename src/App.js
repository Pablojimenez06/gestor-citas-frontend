import { useEffect, useState } from "react";

function App() {
  const [citas, setCitas] = useState([]);

  const [form, setForm] = useState({
    nombre: "",
    email: "",
    fecha: "",
    hora: ""
  });

  const [editId, setEditId] = useState(null);

  // =====================
  // CARGAR CITAS
  // =====================
  const cargarCitas = () => {
    fetch("http://localhost:8000/api/citas")
      .then(res => res.json())
      .then(data => setCitas(data));
  };

  useEffect(() => {
    cargarCitas();
  }, []);

  // =====================
  // INPUTS
  // =====================
  const handleChange = (e) => {
    setForm({
      ...form,
      [e.target.name]: e.target.value
    });
  };

  // =====================
  // SUBMIT (CREAR / EDITAR)
  // =====================
  const handleSubmit = (e) => {
    e.preventDefault();

    if (editId) {
      actualizarCita();
    } else {
      crearCita();
    }
  };

  // =====================
  // CREAR
  // =====================
  const crearCita = () => {
    fetch("http://localhost:8000/api/citas", {
      method: "POST",
      headers: {
        "Content-Type": "application/json"
      },
      body: JSON.stringify(form)
    })
      .then(res => res.json())
      .then(() => {
        cargarCitas();
        setForm({ nombre: "", email: "", fecha: "", hora: "" });
      });
  };

  // =====================
  // ACTUALIZAR
  // =====================
  const actualizarCita = () => {
    fetch(`http://localhost:8000/api/citas/${editId}`, {
      method: "PUT",
      headers: {
        "Content-Type": "application/json"
      },
      body: JSON.stringify(form)
    })
      .then(res => res.json())
      .then(() => {
        cargarCitas();
        setForm({ nombre: "", email: "", fecha: "", hora: "" });
        setEditId(null);
      });
  };

  // =====================
  // ELIMINAR
  // =====================
  const eliminarCita = (id) => {
    fetch(`http://localhost:8000/api/citas/${id}`, {
      method: "DELETE"
    })
      .then(res => res.json())
      .then(() => {
        cargarCitas();
      });
  };

  // =====================
  // UI
  // =====================
  return (
    <div style={{ padding: "20px" }}>
      <h1>Gestor de Citas</h1>

      {/* FORMULARIO */}
      <form onSubmit={handleSubmit}>
        <input
          name="nombre"
          placeholder="Nombre"
          value={form.nombre}
          onChange={handleChange}
        />
        <br />

        <input
          name="email"
          placeholder="Email"
          value={form.email}
          onChange={handleChange}
        />
        <br />

        <input
          name="fecha"
          type="date"
          value={form.fecha}
          onChange={handleChange}
        />
        <br />

        <input
          name="hora"
          type="time"
          value={form.hora}
          onChange={handleChange}
        />
        <br />

        <button type="submit">
          {editId ? "Actualizar cita" : "Crear cita"}
        </button>

        {editId && (
          <button
            type="button"
            onClick={() => {
              setEditId(null);
              setForm({ nombre: "", email: "", fecha: "", hora: "" });
            }}
          >
            Cancelar
          </button>
        )}
      </form>

      <hr />

      {/* LISTA */}
      <h2>Citas</h2>

      {citas.map((cita) => (
        <div key={cita.id} style={{ marginBottom: "10px" }}>
          <p><b>{cita.nombre}</b></p>
          <p>{cita.email}</p>
          <p>{cita.fecha} - {cita.hora}</p>

          <button
            onClick={() => {
              setForm({
                nombre: cita.nombre,
                email: cita.email,
                fecha: cita.fecha,
                hora: cita.hora
              });
              setEditId(cita.id);
            }}
          >
            Editar
          </button>

          <button
            onClick={() => eliminarCita(cita.id)}
            style={{ marginLeft: "10px" }}
          >
            Eliminar
          </button>

          <hr />
        </div>
      ))}
    </div>
  );
}

export default App;