import unittest

from app.confidence import summarize
from app.schemas import EvidenceResult


class ConfidenceTests(unittest.TestCase):
    def test_no_detection_is_low_but_not_incident_rejection(self):
        result = summarize(
            [
                EvidenceResult(
                    index=0,
                    filename="clear.jpg",
                    fire_confidence=0.10,
                    smoke_confidence=0.08,
                    max_detection_confidence=0.10,
                )
            ],
            reported_severity="medium",
            people_at_risk=False,
        )

        self.assertEqual(result.visual_confidence, 0.10)
        self.assertEqual(result.suggested_priority, "low")
        self.assertIn("does not prove", result.summary.lower())

    def test_strong_fire_detection_is_critical(self):
        result = summarize(
            [
                EvidenceResult(
                    index=0,
                    filename="fire.jpg",
                    fire_confidence=0.91,
                    smoke_confidence=0.44,
                    max_detection_confidence=0.91,
                )
            ],
            reported_severity="medium",
            people_at_risk=False,
        )

        self.assertEqual(result.visual_confidence, 0.91)
        self.assertEqual(result.suggested_priority, "critical")

    def test_people_at_risk_escalates_review_priority(self):
        result = summarize(
            [
                EvidenceResult(
                    index=0,
                    filename="smoke.jpg",
                    fire_confidence=0.12,
                    smoke_confidence=0.30,
                    max_detection_confidence=0.30,
                )
            ],
            reported_severity="medium",
            people_at_risk=True,
        )

        self.assertEqual(result.suggested_priority, "high")


if __name__ == "__main__":
    unittest.main()
