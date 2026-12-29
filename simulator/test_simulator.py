import unittest

import simulator


class GenerateSampleTests(unittest.TestCase):
    def test_sample_is_synthetic_and_matches_api_contract(self):
        sample = simulator.generate_sample(42)

        self.assertEqual(
            set(sample),
            {
                "equipment_id",
                "parameter_code",
                "parameter_value",
                "unit",
                "simulation_status",
            },
        )
        self.assertEqual(sample["equipment_id"], 42)
        self.assertEqual(sample["parameter_code"], "SIMULATED_INDEX")
        self.assertEqual(sample["unit"], "demo units")
        self.assertGreaterEqual(sample["parameter_value"], 0)
        self.assertLessEqual(sample["parameter_value"], 100)
        self.assertIn(sample["simulation_status"], {"Normal", "Warning", "Anomaly"})


if __name__ == "__main__":
    unittest.main()
