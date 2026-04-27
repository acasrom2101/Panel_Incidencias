import { Component, OnInit } from '@angular/core';
import { Incidencia, IncidenciasService } from '../../services/incidencias.service';
import { CommonModule } from '@angular/common';
import { FormsModule } from '@angular/forms';
import { HttpClient } from '@angular/common/http';

@Component({
  selector: 'app-incidencias',
  imports: [CommonModule, FormsModule],
  templateUrl: './incidencias.component.html',
  styleUrl: './incidencias.component.scss'
})

/**
 * Componente para recoger, mostrar y operar con las incidencias.
 */
export class IncidenciasComponent implements OnInit {
  vistaActual: 'lista' | 'stats' = 'lista';
  stats: any = null;

  //Lista de incidencias
  incidencias: Incidencia[] = [];
  mensajeStatus: string = 'Conectando con el backend...';

  //Filtros
  textoBusqueda: string = '';
  filtroOrigen: string = 'Todos';
  filtroPrioridad: string = 'Todos';
  filtroEstado: string = 'Todos';

  incidenciaSeleccionada: Incidencia | null = null;

  //Formulario para crear una incidencia
  nuevaIncidencia = {
    origen: 'MantisBT',
    titulo: '',
    descripcion: '',
    prioridad: 'Normal',
    categoria: 'General',
    visibilidad: 'publica'
  };
  creando: boolean = false;

  //Variables para edición
  incidenciaEdicion = {
    id_original: 0,
    origen: '',
    titulo: '',
    descripcion: '',
    estado: '',
    prioridad: '',
    categoria: 'General',
    visibilidad: 'publica'
  };
  editando: boolean = false;

  /**
   * Constructor para el componente de incidencias.
   * @param incidenciasService Servicio dedicado a operaciones CRUD de las incidencias.
   * @param http Ejecuta peticiones HTTP como GET, POST, PUT o DELETE
   */
  constructor(private incidenciasService: IncidenciasService, private http: HttpClient) {}

  /**
   * Al iniciar el componente, carga las incidencias de MantisBT y Redmine
   */
  ngOnInit(): void {
    this.cargarIncidencias();
  }

  /**
   * Accede al servicio y recoge las incidencias de MantisBT y Redmine. Si el backend no es accesible, muestra un mensaje de
   * error por pantalla, y el log del error en la consola.
   */
  cargarIncidencias(): void {
    this.incidenciasService.getIncidencias().subscribe({
      next: (response) => {
        this.incidencias = response.data;
        this.mensajeStatus = response.mensaje;
      },
      error: (err) => {
        this.mensajeStatus = 'Error de conexión con la API de Laravel.';
        console.error(err);
      }
    });
  }

  /**
   * Abre los detalles de una incidencia, mostrando más información de la misma al usuario.
   * @param incidencia Incidencia cuyos detalles queremos ver.
   */
  abrirDetalles(incidencia: Incidencia): void {
    this.incidenciaSeleccionada = incidencia;
  }

  /**
   * Alterna entre la vista de incidencias y la vista de KPIs de las mismas.
   * @param vista Vista actual (o bien lista, o bien stats)
   */
  cambiarVista(vista: 'lista' | 'stats') {
    this.vistaActual = vista;
    if (vista === 'stats') {
      this.cargarStats();
    }
  }

  /**
   * Accede al backend y obtiene las estadísticas de las incidencias.
   */
  cargarStats() {
    this.http.get('http://127.0.0.1:8000/api/stats').subscribe(data => this.stats = data);
  }

  /**
   * Según el filtro seleccionado, muestra aquellas incidencias que corresponden con los filtros indicados.
   */
  get incidenciasFiltradas(): Incidencia[] {
    return this.incidencias.filter(inc => {
      const pasaOrigen = this.filtroOrigen === 'Todos' || inc.origen === this.filtroOrigen;
      
      const pasaPrioridad = this.filtroPrioridad === 'Todos' || inc.prioridad === this.filtroPrioridad;
      const pasaEstado = this.filtroEstado === 'Todos' || inc.estado === this.filtroEstado;

      const texto = this.textoBusqueda.toLowerCase();
      const pasaTexto = texto === '' || 
                        inc.titulo.toLowerCase().includes(texto) || 
                        inc.asignado.toLowerCase().includes(texto) ||
                        inc.id_original.toString().includes(texto);

      return pasaOrigen && pasaPrioridad && pasaEstado && pasaTexto;
    });
  }

  /**
   * Permite al usuario rellenar algunos campos para crear una nueva incidencia en MantisBT o Redmine, aunque sin toda la información que ofrecen estos gestores.
   * @returns Cancela la operación si faltan el título o la descripción de la incidencia.
   */
  enviarNuevaIncidencia(): void {
    if (!this.nuevaIncidencia.titulo || !this.nuevaIncidencia.descripcion) {
      alert('Por favor, rellena título y descripción.');
      return;
    }

    this.creando = true;
    this.incidenciasService.crearIncidencia(this.nuevaIncidencia).subscribe({
      next: (res) => {
        alert(res.mensaje);
        this.creando = false;
        //Limpiamos el formulario
        this.nuevaIncidencia = { origen: 'MantisBT', titulo: '', descripcion: '', prioridad: 'Normal', categoria: 'General', visibilidad: 'Publica' };
        //Recargamos la lista
        this.cargarIncidencias();
      },
      error: (err) => {
        alert('Hubo un error al crear la incidencia.');
        this.creando = false;
        console.error(err);
      }
    });
  }

  /**
   * Marca la incidencia seleccionada como resuelta
   * @param incidencia Incidencia que se va a marcar como resuelta
   */
  marcarComoResuelta(incidencia: Incidencia): void {
    if (confirm(`¿Seguro que deseas marcar la incidencia #${incidencia.id_original} como resuelta?`)) {
      this.incidenciasService.resolverIncidencia(incidencia.id_original, incidencia.origen).subscribe({
        next: (res) => {
          alert('Incidencia resuelta. Actualizando panel...');
          this.cargarIncidencias(); //Recargamos para reflejar cambios
        },
        error: (err) => {
          alert('Error al intentar resolver la incidencia.');
          console.error(err);
        }
      });
    }
  }

  /**
   * Abre un modal para permitir al usuario modificar algunos campos de la incidencia.
   * @param incidencia Incidencia que va a ser modificada por el usuario.
   */
  abrirEdicion(incidencia: Incidencia): void {
    //Copiamos los valores para no afectar a la lista original si el usuario cancela la edición
    this.incidenciaEdicion = {
      id_original: incidencia.id_original,
      origen: incidencia.origen,
      titulo: incidencia.titulo,
      descripcion: incidencia.descripcion,
      estado: incidencia.estado, //Recogemos el estado actual
      prioridad: incidencia.prioridad, //Recogemos la prioridad actual
      categoria: 'General', 
      visibilidad: 'publica'
    };
  }

  /**
   * Guarda los cambios realizados en el editor dentro de MantisBT o Redmine
   * @returns Cancela la operación si faltan el título o la descripción.
   */
  guardarEdicion(): void {
    if (!this.incidenciaEdicion.titulo || !this.incidenciaEdicion.descripcion) {
      alert('Por favor, rellena título y descripción.');
      return;
    }

    this.editando = true;
    this.incidenciasService.actualizarIncidencia(this.incidenciaEdicion.id_original, this.incidenciaEdicion).subscribe({
      next: (res) => {
        alert(res.mensaje);
        this.editando = false;
        this.cargarIncidencias();
      },
      error: (err) => {
        alert('Hubo un error al actualizar la incidencia.');
        this.editando = false;
        console.error(err);
      }
    });
  }

  /**
   * Obtiene los estados de MantisBT y Redmine
   */
  get estadosUnicos(): string[] {
    return [...new Set(this.incidencias.map(i => i.estado))];
  }

  /**
   * Obtiene la prioridad de MantisBT y Redmine
   */
  get prioridadesUnicas(): string[] {
    return [...new Set(this.incidencias.map(i => i.prioridad))];
  }
}