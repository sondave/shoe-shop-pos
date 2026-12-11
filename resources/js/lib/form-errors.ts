export function fieldError(errors: object, field: string): string | undefined {
    return (errors as Partial<Record<string, string>>)[field];
}

export function errorClass(errors: object, field: string): string {
    return fieldError(errors, field) ? 'is-invalid error-field' : '';
}
