export function formatDateTime(value){if(!value)return "Not available";return new Intl.DateTimeFormat("en-PH",{dateStyle:"medium",timeStyle:"short"}).format(new Date(value));}
export function formatIncidentType(value){return {fire:"Fire",smoke:"Smoke",chemical:"Chemical Incident",other:"Other Emergency"}[value]||value||"Unknown";}
export function firstApiError(error,fallback){const errors=error?.response?.data?.errors;if(errors){const message=Object.values(errors).flat()[0];if(message)return message;}return error?.response?.data?.message||fallback;}
