import {test} from 'node:test';import assert from 'node:assert/strict';import {normalizedAmount,totalAmounts,matches} from '../src/lib/format.js';
test('Russian decimal input keeps exact cents',()=>{assert.equal(normalizedAmount('150 000,01'),'150000.01');assert.equal(normalizedAmount('0'),'0.00');});
test('Invalid input cannot silently become zero',()=>{for(const value of ['','-5','1.001','1e5','NaN'])assert.equal(normalizedAmount(value),null);});
test('Total of expense amounts is exact',()=>{assert.equal(totalAmounts([{amount:'0.10'},{amount:'0.20'}]),'0.30');});
test('Questions follow recipient and age',()=>{const when={recipient:['child'],'params.age':{gte:18}};assert.equal(matches({recipient:'child',params:{age:22}},when),true);assert.equal(matches({recipient:'child',params:{age:12}},when),false);assert.equal(matches({recipient:'spouse',params:{age:22}},when),false);assert.equal(matches({recipient:'child',params:{}},when),false);});
