import { Injectable } from '@angular/core';
import { HttpClient } from '@angular/common/http';
import { Observable } from 'rxjs';

/**
 * Interfaz para las entidades de incidencias. Se puede sustituir por un modelo Incidencia con los mismos parámetros.
 */
export interface Incidencia {
  origen: string;
  id_original: number;
  titulo: string;
  estado: string;
  prioridad: string;
  actualizado: string;
  asignado: string;
  descripcion: string;
  fecha_fin: string;
  tiempo_empleado: number;
  enlace: string;
}

/**
 * Interfaz para las respuestes de la API. Se puede sustituir por un modelo ApiResponse con los mismos parámetros.
 */
export interface ApiResponse {
  mensaje: string;
  data: Incidencia[];
}

@Injectable({
  providedIn: 'root'
})

/**
 * Servicio dedicado a las operaciones CRUD relacionadas con las incidencias obtenidas de MantisBT y/o Redmine
 */
export class IncidenciasService {
  //Esta es la URL de la API generada al 
  private apiUrl = 'http://127.0.0.1:8000/api/incidencias';

  /**
   * Constructor para el servicio CRUD de incidiencias
   * @param http Ejecuta peticiones HTTP como GET, POST, PUT o DELETE
   */
  constructor(private http: HttpClient) { }

  /**
   * Devuelve una lista con las incidencias de MantisBT y Redmine obtenidas por el backend.
   * @returns Devuelve un observable con el mensaje de la operación (200, 404, 501, etc) y, en caso de éxito, el listado de
   * incidencias de MantisBT y Redmine.
   */
  getIncidencias(): Observable<ApiResponse> {
    return this.http.get<ApiResponse>(this.apiUrl);
  }

  /**
   * Crea una nueva incidencia para registrarla en el servicio deseado.
   * @param datos Información de la nueva incidencia.
   * @returns Devuelve un observable con el mensaje de la operación (200, 404, 501).
   */
  crearIncidencia(datos: { origen: string, titulo: string, descripcion: string }): Observable<any> {
    return this.http.post(this.apiUrl, datos);
  }

  /**
   * Marca una incidencia existente en MantisBT o Redmine como resuelta.
   * @param idOriginal Id de la incidencia que se va a marcar como resuelta.
   * @param origen Indica si la incidencia procede de MantisBT o Redmine.
   * @returns Devuelve un observable con el mensaje de la operación (200, 404, 501).
   */
  resolverIncidencia(idOriginal: number, origen: string): Observable<any> {
    return this.http.put(`${this.apiUrl}/${idOriginal}/resolver`, { origen: origen });
  }

  /**
   * Actualiza la información de la incidencia editada. Algunos campos solo se pueden modificar desde MantisBT o Redmine.
   * @param idOriginal Id de la incidencia que se va a marcar como resuelta.
   * @param datos Los nuevos valores de la incidencia.
   * @returns Devuelve un observable con el mensaje de la operación (200, 404, 501).
   */
  actualizarIncidencia(idOriginal: number, datos: { origen: string, titulo: string, descripcion: string }): Observable<any> {
    return this.http.put(`${this.apiUrl}/${idOriginal}`, datos);
  }
}