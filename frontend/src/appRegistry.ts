import { lazy, type ComponentType, type LazyExoticComponent } from 'react';

export interface ProductAppProps {
  tenantId: number;
  companyId: number;
  permissions: string[];
}

/**
 * SRA.pdf Page 13: 40 installable lazy-loaded first-party Boltoni ERP applications.
 */
export const appRegistry: Record<string, LazyExoticComponent<ComponentType<ProductAppProps>>> = {
  accounting: lazy(() => import('./apps/accounting')),
  crm: lazy(() => import('./apps/crm')),
  hrms: lazy(() => import('./apps/hrms')),
  inventory: lazy(() => import('./apps/inventory')),
  manufacturing: lazy(() => import('./apps/manufacturing')),
  projects: lazy(() => import('./apps/projects')),
  assets: lazy(() => import('./apps/assets')),
  verticals: lazy(() => import('./apps/verticals')),
  treasury: lazy(() => import('./apps/treasury')),
  recruitment: lazy(() => import('./apps/recruitment')),
  ecommerce: lazy(() => import('./apps/ecommerce')),
  logistics: lazy(() => import('./apps/logistics')),
  dms: lazy(() => import('./apps/dms')),
  automation: lazy(() => import('./apps/automation')),
  legal: lazy(() => import('./apps/legal')),
  facility: lazy(() => import('./apps/facility')),
  marketing: lazy(() => import('./apps/marketing')),
  ehs: lazy(() => import('./apps/ehs')),
  itsm: lazy(() => import('./apps/itsm')),
  procurement: lazy(() => import('./apps/procurement')),
  fieldservice: lazy(() => import('./apps/fieldservice')),
  qms: lazy(() => import('./apps/qms')),
  knowledge: lazy(() => import('./apps/knowledge')),
  iot: lazy(() => import('./apps/iot')),
  billing: lazy(() => import('./apps/billing')),
  maintenance: lazy(() => import('./apps/maintenance')),
  plm: lazy(() => import('./apps/plm')),
  risk: lazy(() => import('./apps/risk')),
  travel: lazy(() => import('./apps/travel')),
  support: lazy(() => import('./apps/support')),
  construction: lazy(() => import('./apps/construction')),
  subcontract: lazy(() => import('./apps/subcontract')),
  printing: lazy(() => import('./apps/printing')),
  agency: lazy(() => import('./apps/agency')),
  itstudio: lazy(() => import('./apps/itstudio')),
  consultancy: lazy(() => import('./apps/consultancy')),
  healthcare: lazy(() => import('./apps/healthcare')),
  education: lazy(() => import('./apps/education')),
  hospitality: lazy(() => import('./apps/hospitality')),
  realestate: lazy(() => import('./apps/realestate')),
};
