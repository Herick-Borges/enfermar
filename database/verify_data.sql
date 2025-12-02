-- Script de verificação e limpeza de dados
-- Verifica se há usuários com role='patient' que também têm registro em tbDoctor

-- 1. Verificar usuários que são pacientes E médicos ao mesmo tempo
SELECT 
    u.id as user_id,
    u.username,
    u.email,
    u.role,
    p.id as patient_id,
    d.id as doctor_id
FROM tbUser u
LEFT JOIN tbPatient p ON u.id = p.user_id
LEFT JOIN tbDoctor d ON u.id = d.user_id
WHERE u.role = 'patient' AND d.id IS NOT NULL;

-- Se a query acima retornar resultados, significa que há inconsistência
-- Para corrigir, você pode:
-- OPÇÃO 1: Remover o registro de paciente de usuários que são médicos
-- DELETE FROM tbPatient WHERE user_id IN (
--     SELECT u.id FROM tbUser u 
--     JOIN tbDoctor d ON u.id = d.user_id 
--     WHERE u.role = 'doctor'
-- );

-- OPÇÃO 2: Ou garantir que médicos não apareçam como pacientes
-- UPDATE tbUser SET role = 'doctor' 
-- WHERE id IN (SELECT user_id FROM tbDoctor);
