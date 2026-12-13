/** Legal identity of the shop owner. Phone, e-mail and bank coordinates are not part of this record. */
export const company = {
  legalName: "SAS BOIS DE CHAUFFAGE BARTHELEMY",
  tradeName: "BOIS DE CHAUFFAGE BARTHELEMY",
  legalForm: "SAS",
  siren: "910 265 180",
  siret: "910 265 180 00018",
  vatNumber: "FR45910265180",
  euid: "FR1203.910265180",
  rcs: "910 265 180 RCS RODEZ",
  address: "LE BOURG, 12550 SAINT-JUERY (France)",
  email: "info@boisdechauffagebarthelemy.fr",
};

export function legalNotice() {
  return `${company.legalName} — SIREN ${company.siren} — SIRET ${company.siret} — N° TVA ${company.vatNumber} — ${company.rcs} — EUID ${company.euid} — ${company.address}`;
}
