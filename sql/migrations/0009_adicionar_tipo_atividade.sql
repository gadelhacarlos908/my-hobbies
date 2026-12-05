-- O tipo de atividade define quais métricas os treinos de um hobby do MyBody têm.
-- Só hobbies de atividade física podem ter tipo; nos outros a coluna fica vazia.
ALTER TABLE hobbies ADD COLUMN tipo_atividade TEXT
    CHECK (tipo_atividade IN ('musculacao', 'corrida', 'caminhada', 'ciclismo', 'natacao', 'luta', 'outro'));

ALTER TABLE hobbies ADD CONSTRAINT hobbies_tipo_atividade_categoria_check
    CHECK (categoria = 'atividade_fisica' OR tipo_atividade IS NULL);
