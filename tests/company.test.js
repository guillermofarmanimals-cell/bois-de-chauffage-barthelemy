import test from "node:test";
import assert from "node:assert/strict";
import { readFileSync } from "fs";
import { company, legalNotice } from "../lib/company.js";

const catalog = JSON.parse(readFileSync(new URL("../data/catalog.json", import.meta.url), "utf8"));
const index = JSON.parse(readFileSync(new URL("../data/index.json", import.meta.url), "utf8"));

test("catalogue store carries the SAS legal identity", () => {
  for (const store of [catalog.store, index.store]) {
    assert.equal(store.name, "Tienda Biomasa");
    assert.equal(store.legalName, company.legalName);
    assert.equal(store.tradeName, company.tradeName);
    assert.equal(store.legalForm, company.legalForm);
    assert.equal(store.siren, company.siren);
    assert.equal(store.siret, company.siret);
    assert.equal(store.vatNumber, company.vatNumber);
    assert.equal(store.euid, company.euid);
    assert.equal(store.rcs, company.rcs);
    assert.equal(store.address, company.address);
    assert.equal(store.warehouse, "SAINT-JUERY (France)");
    assert.equal(store.nif, undefined);
  }
  assert.match(legalNotice(), /FR45910265180/);
  assert.match(legalNotice(), /12550 SAINT-JUERY/);
});

test("published catalogue no longer names the previous company", () => {
  const blob = JSON.stringify(catalog) + JSON.stringify(index);
  for (const old of ["Leñas Oliver", "LEÑAS OLIVER", "B12757431", "B-12757431", "Pintor Cantalapiedra", "Vilafamés", "cs-28318"]) {
    assert.equal(blob.includes(old), false, old);
  }
  const privacy = catalog.pages.find((p) => p.slug === "confidentialite").html;
  assert.match(privacy, /SIRET : 910 265 180 00018/);
  assert.match(privacy, /info@boisdechauffagebarthelemy.fr/);
  assert.equal(privacy.includes("964"), false);
  assert.equal(catalog.store.email, "info@boisdechauffagebarthelemy.fr");
  const about = catalog.pages.find((p) => p.slug === "qui-sommes-nous").html;
  assert.match(about, /Saint-Juéry/);
  assert.match(about, /Livraison est gratuite|livraison est gratuite/);
  assert.equal(about.includes("Vicente"), false);
  assert.equal(catalog.pages.some((p) => p.slug.includes("ticcamaras")), false);
  const home = catalog.pages.find((p) => p.slug === "livraison-gratuite").html;
  assert.match(home, /Livraison gratuite/);
});
