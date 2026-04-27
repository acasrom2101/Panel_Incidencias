import { Routes } from '@angular/router';
import { IncidenciasComponent } from './components/incidencias/incidencias.component';

export const routes: Routes = [
    {path:'incidencias', component:IncidenciasComponent},
    {path:'', redirectTo:'/incidencias', pathMatch:'full'},
    {path:'**', redirectTo:'/incidencias', pathMatch:'full'}
];
